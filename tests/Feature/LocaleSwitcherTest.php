<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleSwitcherTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_switch_locale_and_persist_to_database(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'is_active' => true,
            'locale' => 'ms',
        ]);

        User::factory()->create([
            'is_admin' => false,
            'is_active' => true,
        ]);

        // Default Bahasa Melayu
        $this->actingAs($admin)
            ->get(route('admin.access.index'))
            ->assertOk()
            ->assertSee('Matrix Akses Modul')
            ->assertSee('Kelulusan Cuti')
            ->assertSee('Meja Bantuan')
            ->assertSee('Dokumen')
            ->assertSee('Simpan');

        // Switch to English
        $this->actingAs($admin)
            ->from(route('admin.access.index'))
            ->post(route('locale.update'), ['locale' => 'en'])
            ->assertRedirect(route('admin.access.index'));

        $this->assertSame('en', $admin->fresh()->locale);

        // Verify menus, headings, module names, and buttons switch to English
        $this->actingAs($admin->fresh())
            ->get(route('admin.access.index'))
            ->assertOk()
            ->assertSee('Module Access Matrix')
            ->assertSee('Leave Approvals')
            ->assertSee('Help Desk')
            ->assertSee('Documents')
            ->assertSee('Save');

        // Switch back to Bahasa Melayu
        $this->actingAs($admin->fresh())
            ->from(route('admin.access.index'))
            ->post(route('locale.update'), ['locale' => 'ms'])
            ->assertRedirect(route('admin.access.index'));

        $this->assertSame('ms', $admin->fresh()->locale);
    }

    public function test_guest_can_switch_locale_on_login_page(): void
    {
        // Default login page in BM
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Log Masuk')
            ->assertSee('Ingat saya')
            ->assertSee('BM')
            ->assertSee('EN');

        // Guest switches to English
        $this->from(route('login'))
            ->post(route('locale.update'), ['locale' => 'en'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('locale', 'en');

        $this->withSession(['locale' => 'en'])
            ->get(route('login'))
            ->assertOk()
            ->assertSee('Log In')
            ->assertSee('Remember me');
    }

    public function test_invalid_locale_is_rejected(): void
    {
        $this->from(route('login'))
            ->post(route('locale.update'), ['locale' => 'fr'])
            ->assertSessionHasErrors('locale');
    }

    public function test_en_and_ms_json_files_have_identical_keys(): void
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
