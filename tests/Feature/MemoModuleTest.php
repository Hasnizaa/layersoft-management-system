<?php

namespace Tests\Feature;

use App\Models\Memo;
use App\Models\ModuleUser;
use App\Models\User;
use App\Services\NumberSequenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MemoModuleTest extends TestCase
{
    use RefreshDatabase;

    private function grantMemoAccess(User $user): void
    {
        ModuleUser::updateOrCreate(
            ['user_id' => $user->id, 'module' => 'memo'],
            ['can_view' => true]
        );
    }

    public function test_memo_routes_and_file_downloads_are_protected_by_module_access(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $allowedUser = User::factory()->create();
        $deniedUser = User::factory()->create();
        $this->grantMemoAccess($allowedUser);

        $this->actingAs($admin)->post(route('admin.memos.store'), [
            'mode' => 'upload',
            'ref_no' => 'LYSM/MEMO/2026/001',
            'title' => 'Memo Waktu Bekerja',
            'memo_date' => '2026-12-15',
            'category' => 'HR',
            'description' => 'Makluman jadual kerja',
            'file' => UploadedFile::fake()->create('memo.pdf', 120, 'application/pdf'),
        ])->assertRedirect();

        $memo = Memo::firstOrFail();
        Storage::disk('local')->assertExists($memo->file_path);

        // User tanpa akses modul memo dapat 403
        $this->actingAs($deniedUser)->get(route('modules.memo'))->assertForbidden();
        $this->actingAs($deniedUser)->get(route('memos.show', $memo))->assertForbidden();
        $this->actingAs($deniedUser)->get(route('memos.download', $memo))->assertForbidden();
        $this->actingAs($deniedUser)->get(route('memos.preview', $memo))->assertForbidden();

        // User dengan akses boleh lihat, muat turun, dan pratonton PDF
        $this->actingAs($allowedUser)->get(route('modules.memo'))->assertOk()->assertSee('Memo Waktu Bekerja');
        $this->actingAs($allowedUser)->get(route('memos.show', $memo))->assertOk();
        $this->actingAs($allowedUser)->get(route('memos.download', $memo))->assertOk();
        $this->actingAs($allowedUser)->get(route('memos.preview', $memo))->assertOk();
    }

    public function test_only_admin_can_upload_edit_and_delete_memos(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();
        $this->grantMemoAccess($staff);

        // Staff tidak boleh muat naik
        $this->actingAs($staff)->get(route('admin.memos.create'))->assertForbidden();
        $this->actingAs($staff)->post(route('admin.memos.store'), [])->assertForbidden();

        // Admin muat naik memo
        $this->actingAs($admin)->post(route('admin.memos.store'), [
            'mode' => 'upload',
            'ref_no' => 'LYSM/MEMO/2026/002',
            'title' => 'Memo Kewangan',
            'memo_date' => '2026-12-16',
            'category' => 'Kewangan',
            'file' => UploadedFile::fake()->create('kewangan.pdf', 100, 'application/pdf'),
        ]);

        $memo = Memo::firstOrFail();
        $originalPath = $memo->file_path;

        // Staff tidak boleh edit/padam
        $this->actingAs($staff)->get(route('admin.memos.edit', $memo))->assertForbidden();
        $this->actingAs($staff)->delete(route('admin.memos.destroy', $memo))->assertForbidden();

        // Admin edit
        $this->actingAs($admin)->put(route('admin.memos.update', $memo), [
            'ref_no' => 'LYSM/MEMO/2026/002',
            'title' => 'Memo Kewangan Dikemaskini',
            'memo_date' => '2026-12-16',
            'category' => 'Kewangan',
        ])->assertRedirect(route('memos.show', $memo));

        $this->assertSame('Memo Kewangan Dikemaskini', $memo->refresh()->title);

        // Admin padam
        $this->actingAs($admin)->delete(route('admin.memos.destroy', $memo))->assertRedirect(route('admin.memos.index'));
        $this->assertDatabaseMissing('memos', ['id' => $memo->id]);
        Storage::disk('local')->assertMissing($originalPath);
    }

    public function test_memos_can_be_searched_and_filtered_by_category_and_year(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();
        $this->grantMemoAccess($staff);

        Memo::create([
            'ref_no' => 'REF-2025-01',
            'title' => 'Memo Lama Operasi',
            'memo_date' => '2025-06-10',
            'category' => 'Operasi',
            'source' => Memo::SOURCE_UPLOADED,
            'file_path' => 'memos/old.pdf',
            'uploaded_by' => $admin->id,
        ]);

        Memo::create([
            'ref_no' => 'REF-2026-01',
            'title' => 'Memo Terkini HR',
            'memo_date' => '2026-12-01',
            'category' => 'HR',
            'source' => Memo::SOURCE_UPLOADED,
            'file_path' => 'memos/new.pdf',
            'uploaded_by' => $admin->id,
        ]);

        $this->actingAs($staff)
            ->get(route('modules.memo', ['search' => 'REF-2026', 'category' => 'HR', 'year' => 2026]))
            ->assertOk()
            ->assertSee('Memo Terkini HR')
            ->assertDontSee('Memo Lama Operasi');
    }

    public function test_admin_can_create_composed_memo_generates_sanitized_pdf_and_ref(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('admin.memos.store'), [
            'mode' => 'create',
            'ref_no' => app(NumberSequenceService::class)->generate('MEMO', '2026-12-16'),
            'title' => 'Memo Dalaman',
            'memo_date' => '2026-12-16',
            'category' => 'Umum',
            'description' => 'Ringkasan',
            'to' => 'Semua Staf',
            'from' => 'Pengurusan',
            'body' => '<p>Salam <strong>semua</strong></p><script>alert(1)</script><img src=x onerror=alert(1)> <a href="javascript:alert(1)">klik</a>',
        ]);

        $memo = Memo::firstOrFail();
        $response->assertRedirect(route('memos.show', $memo));

        $this->assertSame(Memo::SOURCE_CREATED, $memo->source);
        $this->assertMatchesRegularExpression('/^LYSM\.MEMO\.26\.\d{3}$/', $memo->ref_no);
        $this->assertNotNull($memo->file_path);
        Storage::disk('local')->assertExists($memo->file_path);

        $this->assertStringNotContainsString('<script', strtolower($memo->body));
        $this->assertStringNotContainsString('onerror', strtolower($memo->body));
        $this->assertStringNotContainsString('javascript:', strtolower($memo->body));
        $this->assertStringContainsString('<strong>semua</strong>', $memo->body);

        // User with access can download
        $staff = User::factory()->create();
        $this->grantMemoAccess($staff);
        $this->actingAs($staff)->get(route('memos.download', $memo))->assertOk();
        $this->actingAs($staff)->put(route('admin.memos.update', $memo), [])->assertForbidden();
        $this->actingAs($staff)->delete(route('admin.memos.destroy', $memo))->assertForbidden();
    }

    public function test_memo_counter_starts_at_001_and_resets_for_new_year(): void
    {
        $svc = app(NumberSequenceService::class);

        $this->assertSame('LYSM.MEMO.26.001', $svc->generate('MEMO', '2026-01-05'));
        $this->assertSame('LYSM.MEMO.26.002', $svc->generate('MEMO', '2026-02-05'));
        $this->assertSame('LYSM.MEMO.27.001', $svc->generate('MEMO', '2027-01-05'));
    }
}
