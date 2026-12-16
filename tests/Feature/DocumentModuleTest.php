<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Document;
use App\Models\ModuleUser;
use App\Models\User;
use App\Services\DocumentNumberService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentModuleTest extends TestCase
{
    use RefreshDatabase;

    private function createStaffWithDocumentAccess(): User
    {
        $user = User::factory()->create(['is_admin' => false, 'is_active' => true]);

        ModuleUser::create([
            'user_id' => $user->id,
            'module' => 'documents',
            'can_view' => true,
        ]);

        return $user;
    }

    private function createCustomer(string $name = 'Syarikat Contoh Sdn Bhd'): Customer
    {
        return Customer::create([
            'name' => $name,
            'reg_no' => '202201001122',
            'address' => "No. 8, Jalan Teknologi,\n47810 Petaling Jaya, Selangor",
            'contact_person' => 'Encik Ahmad',
            'email' => 'ahmad@contoh.test',
            'phone' => '03-77778888',
        ]);
    }

    public function test_document_number_format_separate_counters_consecutive_and_year_reset(): void
    {
        $service = app(DocumentNumberService::class);

        $this->assertSame('LYSM.QUO.26.001', $service->generate('QUO', '2026-03-10'));
        $this->assertSame('LYSM.INV.26.001', $service->generate('INV', '2026-03-10'));
        $this->assertSame('LYSM.DN.26.001', $service->generate('DN', '2026-03-10'));
        $this->assertSame('LYSM.DO.26.001', $service->generate('DO', '2026-03-10'));

        // Consecutive documents have no duplicates
        $this->assertSame('LYSM.INV.26.002', $service->generate('INV', '2026-05-01'));
        $this->assertSame('LYSM.INV.26.003', $service->generate('INV', '2026-12-31'));

        // Counter resets on a new year
        $this->assertSame('LYSM.INV.27.001', $service->generate('INV', '2027-01-02'));
        $this->assertSame('LYSM.QUO.27.001', $service->generate('QUO', '2027-01-02'));
    }

    public function test_draft_can_be_edited_directly_and_issued_cannot_be_edited(): void
    {
        $staff = $this->createStaffWithDocumentAccess();
        $customer = $this->createCustomer();

        $createResponse = $this->actingAs($staff)->post(route('documents.store'), [
            'doc_type' => 'QUO',
            'customer_id' => $customer->id,
            'doc_date' => '2026-06-15',
            'valid_until' => '2026-07-15',
            'subject' => 'Sebut Harga Sistem',
            'discount' => '0',
            'tax_rate' => '0',
            'items' => [
                ['description' => 'Pembangunan Modul', 'quantity' => '1', 'unit' => 'lot', 'unit_price' => '1500.00'],
            ],
        ]);

        $document = Document::firstOrFail();
        $createResponse->assertRedirect(route('documents.show', $document));
        $this->assertSame('LYSM.QUO.26.001', $document->full_number);
        $this->assertSame(Document::STATUS_DRAFT, $document->status);

        // Draft can be edited directly without creating a new revision
        $this->actingAs($staff)
            ->put(route('documents.update', $document), [
                'customer_id' => $customer->id,
                'doc_date' => '2026-06-15',
                'valid_until' => '2026-07-20',
                'subject' => 'Sebut Harga Sistem Kemaskini',
                'discount' => '100.00',
                'tax_rate' => '8.00',
                'items' => [
                    ['description' => 'Pembangunan Modul', 'quantity' => '2', 'unit' => 'lot', 'unit_price' => '1500.00'],
                ],
            ])
            ->assertRedirect(route('documents.show', $document));

        $document->refresh();
        $this->assertSame(1, Document::count());
        $this->assertSame(0, $document->revision);
        $this->assertSame('Sebut Harga Sistem Kemaskini', $document->subject);

        // Issue document
        $this->actingAs($staff)
            ->post(route('documents.issue', $document))
            ->assertRedirect(route('documents.show', $document));

        $document->refresh();
        $this->assertSame(Document::STATUS_ISSUED, $document->status);

        // Issued document cannot be edited directly (403)
        $this->actingAs($staff)
            ->get(route('documents.edit', $document))
            ->assertForbidden();

        $this->actingAs($staff)
            ->put(route('documents.update', $document), [
                'customer_id' => $customer->id,
                'doc_date' => '2026-06-15',
                'items' => [
                    ['description' => 'Cubaan Ubah', 'quantity' => '1', 'unit' => 'lot', 'unit_price' => '10.00'],
                ],
            ])
            ->assertForbidden();
    }

    public function test_revision_workflow_creates_01_and_02_with_single_latest_and_readonly_old_versions(): void
    {
        $staff = $this->createStaffWithDocumentAccess();
        $customer = $this->createCustomer();

        $this->actingAs($staff)->post(route('documents.store'), [
            'doc_type' => 'INV',
            'customer_id' => $customer->id,
            'doc_date' => '2026-04-01',
            'due_date' => '2026-05-01',
            'subject' => 'Invois Fasa 1',
            'discount' => '0',
            'tax_rate' => '0',
            'items' => [
                ['description' => 'Servis Fasa 1', 'quantity' => '1', 'unit' => 'lot', 'unit_price' => '2000.00'],
            ],
        ]);

        $rev0 = Document::firstOrFail();
        $this->actingAs($staff)->post(route('documents.issue', $rev0));

        // First revision -> -01
        $this->actingAs($staff)
            ->post(route('documents.revise', $rev0))
            ->assertRedirect();

        $rev1 = Document::where('base_number', $rev0->base_number)->where('revision', 1)->firstOrFail();
        $rev0->refresh();

        $this->assertSame('LYSM.INV.26.001-01', $rev1->full_number);
        $this->assertSame(Document::STATUS_DRAFT, $rev1->status);
        $this->assertTrue($rev1->is_latest);
        $this->assertFalse($rev0->is_latest);
        $this->assertCount(1, $rev1->items);

        // Old revision cannot be edited or revised again
        $this->actingAs($staff)->get(route('documents.edit', $rev0))->assertForbidden();
        $this->actingAs($staff)->post(route('documents.revise', $rev0))->assertForbidden();

        // Issue -01 and create -02
        $this->actingAs($staff)->post(route('documents.issue', $rev1));
        $this->actingAs($staff)->post(route('documents.revise', $rev1));

        $rev2 = Document::where('base_number', $rev0->base_number)->where('revision', 2)->firstOrFail();
        $this->assertSame('LYSM.INV.26.001-02', $rev2->full_number);
        $this->assertTrue($rev2->is_latest);

        // Only one is_latest = true across the entire revision chain
        $this->assertSame(
            1,
            Document::where('base_number', $rev0->base_number)->where('is_latest', true)->count()
        );
    }

    public function test_bcmath_calculations_for_subtotal_discount_tax_and_total(): void
    {
        $staff = $this->createStaffWithDocumentAccess();
        $customer = $this->createCustomer();

        $this->actingAs($staff)->post(route('documents.store'), [
            'doc_type' => 'INV',
            'customer_id' => $customer->id,
            'doc_date' => '2026-08-01',
            'discount' => '10.00',
            'tax_rate' => '8.00',
            'items' => [
                ['description' => 'Item A', 'quantity' => '3', 'unit' => 'unit', 'unit_price' => '33.33'], // 99.99
                ['description' => 'Item B', 'quantity' => '1', 'unit' => 'unit', 'unit_price' => '0.10'],  // 0.10
                ['description' => 'Item C', 'quantity' => '1', 'unit' => 'unit', 'unit_price' => '0.20'],  // 0.20
            ],
        ]);

        // Subtotal = 99.99 + 0.10 + 0.20 = 100.29
        // Taxable = 100.29 - 10.00 = 90.29
        // Tax (8%) = 90.29 * 0.08 = 7.2232 -> 7.22
        // Total = 90.29 + 7.22 = 97.51
        $doc = Document::firstOrFail();
        $this->assertSame('100.29', (string) $doc->subtotal);
        $this->assertSame('10.00', (string) $doc->discount);
        $this->assertSame('8.00', (string) $doc->tax_rate);
        $this->assertSame('7.22', (string) $doc->tax_amount);
        $this->assertSame('97.51', (string) $doc->total);
    }

    public function test_delivery_order_does_not_store_or_display_prices(): void
    {
        $staff = $this->createStaffWithDocumentAccess();
        $customer = $this->createCustomer();

        $this->actingAs($staff)->post(route('documents.store'), [
            'doc_type' => 'DO',
            'customer_id' => $customer->id,
            'doc_date' => '2026-08-10',
            'subject' => 'Penghantaran Perkakasan',
            // Even if tampered pricing values are submitted, DO must ignore them
            'discount' => '50.00',
            'tax_rate' => '8.00',
            'items' => [
                ['description' => 'Server Rack 42U', 'quantity' => '2', 'unit' => 'unit', 'unit_price' => '9999.99'],
            ],
        ]);

        $do = Document::with('items')->firstOrFail();
        $this->assertSame('LYSM.DO.26.001', $do->full_number);
        $this->assertSame('0.00', (string) $do->subtotal);
        $this->assertSame('0.00', (string) $do->discount);
        $this->assertSame('0.00', (string) $do->tax_rate);
        $this->assertSame('0.00', (string) $do->tax_amount);
        $this->assertSame('0.00', (string) $do->total);
        $this->assertSame('0.00', (string) $do->items->first()->unit_price);
        $this->assertSame('0.00', (string) $do->items->first()->amount);

        $this->actingAs($staff)
            ->get(route('documents.show', $do))
            ->assertOk()
            ->assertSee('Server Rack 42U')
            ->assertDontSee('9,999.99')
            ->assertDontSee(__('documents.item_unit_price'));
    }

    public function test_authorization_scoping_void_by_admin_only_and_no_delete(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'is_active' => true]);
        $owner = $this->createStaffWithDocumentAccess();
        $otherStaff = $this->createStaffWithDocumentAccess();
        $noAccessStaff = User::factory()->create(['is_admin' => false, 'is_active' => true]);
        $customer = $this->createCustomer();

        // User without module access gets 403
        $this->actingAs($noAccessStaff)->get(route('modules.documents'))->assertForbidden();

        // Owner creates a document
        $this->actingAs($owner)->post(route('documents.store'), [
            'doc_type' => 'DN',
            'customer_id' => $customer->id,
            'doc_date' => '2026-09-01',
            'items' => [
                ['description' => 'Caj Tambahan', 'quantity' => '1', 'unit' => 'lot', 'unit_price' => '250.00'],
            ],
        ]);
        $doc = Document::firstOrFail();

        // Other staff cannot view, edit, or download owner's document
        $this->actingAs($otherStaff)->get(route('documents.show', $doc))->assertForbidden();
        $this->actingAs($otherStaff)->get(route('documents.edit', $doc))->assertForbidden();
        $this->actingAs($otherStaff)->get(route('documents.pdf', $doc))->assertForbidden();

        // Owner cannot void (admin only)
        $this->actingAs($owner)
            ->post(route('documents.void', $doc), ['void_reason' => 'Tersilap rekod'])
            ->assertForbidden();

        // Admin can view and void with mandatory reason
        $this->actingAs($admin)->get(route('documents.show', $doc))->assertOk();
        $this->actingAs($admin)
            ->post(route('documents.void', $doc), ['void_reason' => ''])
            ->assertSessionHasErrors('void_reason');

        $this->actingAs($admin)
            ->post(route('documents.void', $doc), ['void_reason' => 'Invois berganda'])
            ->assertRedirect(route('documents.show', $doc));

        $doc->refresh();
        $this->assertSame(Document::STATUS_VOID, $doc->status);
        $this->assertSame($admin->id, $doc->voided_by);
        $this->assertSame('Invois berganda', $doc->void_reason);

        // Voided document cannot be edited
        $this->actingAs($admin)->get(route('documents.edit', $doc))->assertForbidden();

        // Document cannot be deleted (no DELETE route & policy denies)
        $this->assertFalse($admin->can('delete', $doc));
        $this->actingAs($admin)->delete('/documents/'.$doc->id)->assertStatus(405);
    }

    public function test_pdf_and_docx_downloads_return_valid_responses(): void
    {
        $staff = $this->createStaffWithDocumentAccess();
        $customer = $this->createCustomer();

        $this->actingAs($staff)->post(route('documents.store'), [
            'doc_type' => 'INV',
            'customer_id' => $customer->id,
            'doc_date' => '2026-10-05',
            'subject' => 'Ujian Eksport <script>alert(1)</script>',
            'items' => [
                ['description' => 'Lesen Tahunan', 'quantity' => '1', 'unit' => 'tahun', 'unit_price' => '1200.00'],
            ],
        ]);

        $doc = Document::firstOrFail();

        $pdfResponse = $this->actingAs($staff)->get(route('documents.pdf', $doc));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
        $this->assertStringContainsString('LYSM.INV.26.001.pdf', (string) $pdfResponse->headers->get('content-disposition'));

        $docxResponse = $this->actingAs($staff)->get(route('documents.docx', $doc));
        $docxResponse->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            (string) $docxResponse->headers->get('content-type')
        );
        $this->assertStringContainsString('LYSM.INV.26.001.docx', (string) $docxResponse->headers->get('content-disposition'));
    }

    public function test_customer_crud_is_shared_for_users_with_documents_access(): void
    {
        $staff = $this->createStaffWithDocumentAccess();

        $this->actingAs($staff)
            ->post(route('documents.customers.store'), [
                'name' => 'Pelanggan Baharu Sdn Bhd',
                'reg_no' => '202601009999',
                'email' => 'billing@pelanggan.test',
                'phone' => '03-99990000',
            ])
            ->assertRedirect(route('documents.customers.index'));

        $customer = Customer::firstOrFail();
        $this->assertSame('Pelanggan Baharu Sdn Bhd', $customer->name);

        $this->actingAs($staff)
            ->put(route('documents.customers.update', $customer), [
                'name' => 'Pelanggan Kemaskini Sdn Bhd',
            ])
            ->assertRedirect(route('documents.customers.index'));

        $this->assertSame('Pelanggan Kemaskini Sdn Bhd', $customer->fresh()->name);

        $this->actingAs($staff)
            ->delete(route('documents.customers.destroy', $customer))
            ->assertRedirect(route('documents.customers.index'));

        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
    }

    public function test_en_and_ms_translation_files_have_identical_keys(): void
    {
        $en = json_decode((string) file_get_contents(base_path('lang/en.json')), true, 512, JSON_THROW_ON_ERROR);
        $ms = json_decode((string) file_get_contents(base_path('lang/ms.json')), true, 512, JSON_THROW_ON_ERROR);

        $enKeys = array_keys($en);
        $msKeys = array_keys($ms);
        sort($enKeys);
        sort($msKeys);

        $this->assertSame($enKeys, $msKeys);
    }
}
