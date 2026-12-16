<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\ModuleUser;
use App\Models\User;
use App\Notifications\ClaimDecidedNotification;
use App\Notifications\ClaimSubmittedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClaimModuleTest extends TestCase
{
    use RefreshDatabase;

    private function grantClaimAccess(User $user): void
    {
        ModuleUser::updateOrCreate(
            ['user_id' => $user->id, 'module' => 'claim'],
            ['can_view' => true]
        );
    }

    public function test_claim_total_is_computed_correctly_and_receipts_are_stored_privately(): void
    {
        Storage::fake('local');
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();
        $otherUser = User::factory()->create();
        $this->grantClaimAccess($staff);
        $this->grantClaimAccess($otherUser);

        $response = $this->actingAs($staff)->post(route('claims.store'), [
            'title' => 'Tuntutan Lawatan Tapak',
            'claim_date' => '2026-12-16',
            'total_amount' => '1.00', // sengaja hantar jumlah palsu untuk uji server kira semula
            'items' => [
                [
                    'description' => 'Tol lebuh raya',
                    'amount' => '18.50',
                    'receipt' => UploadedFile::fake()->create('tol.pdf', 80, 'application/pdf'),
                ],
                [
                    'description' => 'Makan tengah hari',
                    'amount' => '24.75',
                    'receipt' => UploadedFile::fake()->image('makan.jpg'),
                ],
            ],
        ]);

        $claim = Claim::with('items')->firstOrFail();
        $response->assertRedirect(route('claims.show', $claim));

        $this->assertSame('43.25', $claim->total_amount);
        $this->assertCount(2, $claim->items);
        $this->assertSame(Claim::STATUS_PENDING, $claim->status);

        foreach ($claim->items as $item) {
            Storage::disk('local')->assertExists($item->receipt_path);
        }

        Notification::assertSentTo($admin, ClaimSubmittedNotification::class);

        // Pemilik dan admin boleh muat turun resit; user lain 403
        $firstItem = $claim->items->first();
        $this->actingAs($staff)->get(route('claims.items.receipt', [$claim, $firstItem]))->assertOk();
        $this->actingAs($admin)->get(route('claims.items.receipt', [$claim, $firstItem]))->assertOk();
        $this->actingAs($otherUser)->get(route('claims.items.receipt', [$claim, $firstItem]))->assertForbidden();
        $this->actingAs($otherUser)->get(route('claims.show', $claim))->assertForbidden();
    }

    public function test_pending_claim_can_be_edited_and_cancelled_but_not_after_approval(): void
    {
        Storage::fake('local');
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();
        $otherUser = User::factory()->create();
        $this->grantClaimAccess($staff);
        $this->grantClaimAccess($otherUser);

        $this->actingAs($staff)->post(route('claims.store'), [
            'title' => 'Tuntutan Awal',
            'claim_date' => '2026-12-16',
            'items' => [
                ['description' => 'Alat tulis', 'amount' => '10.00'],
            ],
        ]);

        $claim = Claim::firstOrFail();

        // User biasa tidak boleh approve (403)
        $this->actingAs($otherUser)
            ->patch(route('admin.claims.approve', $claim))
            ->assertForbidden();

        // Edit selagi pending
        $this->actingAs($staff)->put(route('claims.update', $claim), [
            'title' => 'Tuntutan Dikemaskini',
            'claim_date' => '2026-12-16',
            'items' => [
                ['description' => 'Alat tulis', 'amount' => '15.00'],
                ['description' => 'Cetakan', 'amount' => '5.50'],
            ],
        ])->assertRedirect(route('claims.show', $claim));

        $claim->refresh();
        $this->assertSame('Tuntutan Dikemaskini', $claim->title);
        $this->assertSame('20.50', $claim->total_amount);

        // Admin approve
        $this->actingAs($admin)
            ->patch(route('admin.claims.approve', $claim), [
                'admin_remarks' => 'Resit lengkap',
            ])
            ->assertRedirect(route('admin.claims.show', $claim));

        $claim->refresh();
        $this->assertSame(Claim::STATUS_APPROVED, $claim->status);
        Notification::assertSentTo($staff, ClaimDecidedNotification::class);

        // Tidak boleh edit atau batal selepas diluluskan
        $this->actingAs($staff)->get(route('claims.edit', $claim))->assertForbidden();
        $this->actingAs($staff)->delete(route('claims.destroy', $claim))->assertForbidden();
    }

    public function test_owner_can_cancel_pending_claim(): void
    {
        Storage::fake('local');

        $staff = User::factory()->create();
        $this->grantClaimAccess($staff);

        $this->actingAs($staff)->post(route('claims.store'), [
            'title' => 'Tuntutan Batal',
            'claim_date' => '2026-12-16',
            'items' => [
                [
                    'description' => 'Parkir',
                    'amount' => '8.00',
                    'receipt' => UploadedFile::fake()->create('parkir.pdf', 20, 'application/pdf'),
                ],
            ],
        ]);

        $claim = Claim::with('items')->firstOrFail();
        $receiptPath = $claim->items->first()->receipt_path;

        $this->actingAs($staff)
            ->delete(route('claims.destroy', $claim))
            ->assertRedirect(route('modules.claim'));

        $this->assertDatabaseMissing('claims', ['id' => $claim->id]);
        Storage::disk('local')->assertMissing($receiptPath);
    }
}
