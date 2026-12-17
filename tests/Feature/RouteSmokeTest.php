<?php

namespace Tests\Feature;

use App\Models\ModuleUser;
use App\Models\User;
use Database\Seeders\LeaveTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RouteSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LeaveTypeSeeder::class);
    }

    public function test_admin_can_open_all_primary_pages(): void
    {
        $admin = User::factory()->admin()->create();

        $routes = [
            'dashboard',
            'modules.calendar',
            'modules.memo',
            'modules.project',
            'modules.documents',
            'admin.users.index',
            'admin.access.index',
            'admin.leave-requests.index',
            'admin.claims.index',
            'admin.memos.index',
            'admin.leave-balances.index',
        ];

        foreach ($routes as $name) {
            $this->actingAs($admin)
                ->get(route($name))
                ->assertOk("Admin GET {$name} did not return 200.");
        }
    }

    public function test_regular_user_can_open_personal_pages_but_not_admin_pages(): void
    {
        $user = User::factory()->create();

        foreach (['leave', 'claim', 'memo', 'calendar'] as $module) {
            ModuleUser::updateOrCreate(
                ['user_id' => $user->id, 'module' => $module],
                ['can_view' => true]
            );
        }

        foreach (['dashboard', 'modules.leave', 'modules.claim', 'modules.memo', 'modules.calendar'] as $name) {
            $this->actingAs($user)
                ->get(route($name))
                ->assertOk("User GET {$name} did not return 200.");
        }

        $adminRoutes = [
            'admin.leave-requests.index',
            'admin.leave-balances.index',
            'admin.claims.index',
            'admin.memos.index',
            'admin.users.index',
            'admin.access.index',
        ];

        foreach ($adminRoutes as $name) {
            $this->actingAs($user)
                ->get(route($name))
                ->assertForbidden("User GET {$name} was not forbidden.");
        }

        $this->actingAs($user)
            ->post(route('admin.calendar-events.store'), [])
            ->assertForbidden();
    }

    public function test_all_referenced_route_names_are_registered(): void
    {
        $registered = [];
        foreach (Route::getRoutes() as $route) {
            if ($name = $route->getName()) {
                $registered[$name] = true;
            }
        }

        // Pendaftaran awam sengaja dibuang; view lama hanya dibenarkan jika dijaga Route::has().
        $this->assertFalse(Route::has('register'));

        // Nama 'modules.' dalam test ialah awalan dinamik, bukan nama route literal.
        foreach (array_keys(config('modules', [])) as $module) {
            $this->assertArrayHasKey('modules.'.$module, $registered);
        }

        $missing = [];
        foreach ($this->referencedRouteNames() as $name => $files) {
            if (str_ends_with($name, '.') || isset($registered[$name])) {
                continue;
            }

            $allGuarded = true;
            foreach ($files as $file) {
                $content = (string) file_get_contents($file);
                $guarded = str_contains($content, "Route::has('{$name}')")
                    || str_contains($content, 'Route::has("'.$name.'")');

                if (! $guarded) {
                    $allGuarded = false;
                    break;
                }
            }

            if (! $allGuarded) {
                $missing[$name] = $files;
            }
        }

        $this->assertSame([], $missing, 'Nama route dirujuk tetapi tidak wujud: '.implode(', ', array_keys($missing)));
    }

    /**
     * @return array<string, list<string>>
     */
    private function referencedRouteNames(): array
    {
        $directories = [
            base_path('resources/views'),
            base_path('config'),
            base_path('app'),
            base_path('tests'),
        ];

        $references = [];

        foreach ($directories as $directory) {
            if (! is_dir($directory)) {
                continue;
            }

            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)
            );

            foreach ($iterator as $file) {
                if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.php')) {
                    continue;
                }

                $content = (string) file_get_contents($file->getPathname());

                // $this->route('x') / $request->route('token') / Notification::route('mail') ialah capaian parameter / driver mel, bukan nama route.
                $content = preg_replace('/\$this\s*->\s*route\s*\(|\$request\s*->\s*route\s*\(|Notification\s*->\s*route\s*\(\s*[\'"]mail[\'"]|\broute\s*\(\s*[\'"]mail[\'"]/', '', $content);

                if (preg_match_all("/\\broute\\(\\s*['\"]([A-Za-z0-9_.-]+)['\"]/", $content, $matches)) {
                    foreach ($matches[1] as $name) {
                        $references[$name][] = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname());
                    }
                }
            }
        }

        return $references;
    }
}
