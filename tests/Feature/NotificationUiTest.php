<?php

namespace Tests\Feature;

use App\Mail\TestMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class NotificationUiTest extends TestCase
{
    use RefreshDatabase;

    private function notificationFor(User $user, string $title, array $data = [], bool $read = false, $createdAt = null): DatabaseNotification
    {
        return $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\DemoNotification',
            'data' => array_merge([
                'event' => 'leave.submitted',
                'title' => $title,
                'body' => $title.' body',
                'url' => route('dashboard'),
                'icon' => 'calendar-days',
                'module' => 'leave',
            ], $data),
            'read_at' => $read ? now() : null,
            'created_at' => $createdAt ?? now(),
            'updated_at' => $createdAt ?? now(),
        ]);
    }

    public function test_bell_shows_only_the_ten_latest_notifications_and_refreshes_via_feed(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 12; $i++) {
            $this->notificationFor($user, 'Notification '.$i, [], false, now()->addSeconds($i));
        }

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Notification 12')
            ->assertSee('Notification 3')
            ->assertDontSee('Notification 2')
            ->assertSee(__('notifications.bell.view_all'));

        $response = $this->actingAs($user)
            ->getJson(route('notifications.feed'))
            ->assertOk()
            ->assertJsonPath('unread_count', 12)
            ->assertJsonStructure(['unread_count', 'html']);

        $html = (string) $response->json('html');
        $this->assertStringContainsString('Notification 12', $html);
        $this->assertStringNotContainsString('Notification 2', $html);
    }

    public function test_notifications_page_filters_and_paginates(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 17; $i++) {
            $this->notificationFor($user, 'Leave '.$i, [], false, now()->addSeconds($i));
        }
        $this->notificationFor($user, 'Claim read', ['module' => 'claim'], true, now()->addSeconds(30));

        $page = $this->actingAs($user)->get(route('notifications.index'))->assertOk();
        $paginator = $page->viewData('notifications');
        $this->assertSame(18, $paginator->total());
        $this->assertCount(15, $paginator->items());

        $unread = $this->actingAs($user)
            ->get(route('notifications.index', ['filter' => 'unread']))
            ->assertOk()
            ->viewData('notifications');
        $this->assertSame(17, $unread->total());
        $this->assertTrue($unread->getCollection()->every(fn ($notification): bool => $notification->read_at === null));

        $claims = $this->actingAs($user)
            ->get(route('notifications.index', ['module' => 'claim']))
            ->assertOk()
            ->viewData('notifications');
        $this->assertSame(1, $claims->total());
        $this->assertSame('Claim read', $claims->first()->data['title']);
    }

    public function test_mark_read_unread_delete_and_mark_all_read(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $notification = $this->notificationFor($owner, 'Hello');
        $second = $this->notificationFor($owner, 'Second');

        $this->actingAs($owner)
            ->post(route('notifications.read', $notification->id))
            ->assertRedirect(route('dashboard'));
        $this->assertNotNull($notification->fresh()->read_at);

        $this->actingAs($owner)
            ->post(route('notifications.unread', $notification->id))
            ->assertRedirect();
        $this->assertNull($notification->fresh()->read_at);

        $this->actingAs($other)->post(route('notifications.read', $notification->id))->assertForbidden();
        $this->actingAs($other)->post(route('notifications.unread', $notification->id))->assertForbidden();
        $this->actingAs($other)->delete(route('notifications.destroy', $notification->id))->assertForbidden();

        $this->actingAs($owner)->post(route('notifications.read-all'))->assertRedirect();
        $this->assertNotNull($notification->fresh()->read_at);
        $this->assertNotNull($second->fresh()->read_at);

        $this->actingAs($owner)->delete(route('notifications.destroy', $notification->id))->assertRedirect();
        $this->assertDatabaseMissing('notifications', ['id' => $notification->id]);
    }

    public function test_settings_page_saves_preferences_and_restores_defaults(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('settings.notifications.update'), [
                'events' => [
                    'memo.published' => ['via_database' => '1'],
                    'project.comment' => ['via_mail' => '1'],
                ],
            ])
            ->assertRedirect(route('settings.notifications.edit'));

        $this->assertDatabaseHas('notification_preferences', [
            'user_id' => $user->id,
            'event_key' => 'memo.published',
            'via_database' => true,
            'via_mail' => false,
        ]);
        $this->assertDatabaseHas('notification_preferences', [
            'user_id' => $user->id,
            'event_key' => 'project.comment',
            'via_database' => false,
            'via_mail' => true,
        ]);

        $this->actingAs($user)
            ->post(route('settings.notifications.reset'))
            ->assertRedirect(route('settings.notifications.edit'));

        $this->assertDatabaseCount('notification_preferences', 0);
    }

    public function test_settings_page_only_shows_events_relevant_to_the_role(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($user)
            ->get(route('settings.notifications.edit'))
            ->assertOk()
            ->assertSee(__('notifications.events.project_comment.label'))
            ->assertSee(__('notifications.events.leave_decided.label'))
            ->assertDontSee(__('notifications.events.leave_submitted.label'))
            ->assertSee(__('notifications.settings.locked_help'));

        $this->actingAs($admin)
            ->get(route('settings.notifications.edit'))
            ->assertOk()
            ->assertSee(__('notifications.events.leave_submitted.label'))
            ->assertDontSee(__('notifications.events.leave_decided.label'));
    }

    public function test_regular_user_cannot_access_mail_settings(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.mail-settings.index'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.mail-settings.test'), ['email' => 'qa@example.test'])->assertForbidden();
    }

    public function test_mail_settings_page_never_displays_the_password(): void
    {
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => 'smtp.example.test',
            'mail.mailers.smtp.port' => 587,
            'mail.mailers.smtp.username' => 'smtp-user',
            'mail.mailers.smtp.password' => 'top-secret-password',
        ]);

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.mail-settings.index'))
            ->assertOk()
            ->assertSee('smtp.example.test')
            ->assertSee('587')
            ->assertSee('smtp-user')
            ->assertDontSee('top-secret-password');
    }

    public function test_admin_can_send_a_test_email(): void
    {
        Mail::fake();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.mail-settings.test'), ['email' => 'qa@example.test'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        Mail::assertSent(TestMail::class, fn (TestMail $mail): bool => $mail->hasTo('qa@example.test'));
    }

    public function test_test_email_failure_is_reported_without_leaking_the_password(): void
    {
        config(['mail.mailers.smtp.password' => 'top-secret-password']);

        Mail::shouldReceive('to->send')
            ->andThrow(new RuntimeException('Authentication failed for top-secret-password'));

        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)
            ->post(route('admin.mail-settings.test'), ['email' => 'qa@example.test']);

        $response->assertRedirect()->assertSessionHasErrors('email');
        $error = (string) session('errors')->first('email');
        $this->assertStringContainsString('Authentication failed', $error);
        $this->assertStringContainsString('********', $error);
        $this->assertStringNotContainsString('top-secret-password', $error);
    }

    public function test_test_email_endpoint_is_throttled(): void
    {
        Mail::fake();
        $admin = User::factory()->admin()->create();

        for ($i = 0; $i < 3; $i++) {
            $this->actingAs($admin)
                ->post(route('admin.mail-settings.test'), ['email' => 'qa@example.test'])
                ->assertRedirect();
        }

        $this->actingAs($admin)
            ->post(route('admin.mail-settings.test'), ['email' => 'qa@example.test'])
            ->assertStatus(429);
    }

    public function test_notification_routes_smoke(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($user)->get(route('notifications.index'))->assertOk();
        $this->actingAs($user)->get(route('settings.notifications.edit'))->assertOk();
        $this->actingAs($user)->getJson(route('notifications.feed'))->assertOk();
        $this->actingAs($admin)->get(route('admin.mail-settings.index'))->assertOk();
    }

    public function test_english_and_malay_language_keys_match(): void
    {
        $en = array_keys(json_decode((string) file_get_contents(lang_path('en.json')), true));
        $ms = array_keys(json_decode((string) file_get_contents(lang_path('ms.json')), true));

        sort($en);
        sort($ms);

        $this->assertSame($ms, $en, 'lang/en.json and lang/ms.json must contain the same keys.');
    }
}
