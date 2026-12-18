<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\ModuleUser;
use App\Models\NotificationPreference;
use App\Models\User;
use App\Notifications\CardAssignedNotification;
use App\Notifications\LeaveRequestDecidedNotification;
use App\Notifications\LeaveRequestSubmittedNotification;
use App\Notifications\MemoPublishedNotification;
use App\Notifications\TicketCreatedConfirmation;
use App\Services\NotificationPreferenceService;
use Database\Seeders\LeaveTypeSeeder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NotificationSystemTest extends TestCase
{
    use RefreshDatabase;

    private function leaveType(): LeaveType
    {
        $this->seed(LeaveTypeSeeder::class);

        return LeaveType::query()->firstOrFail();
    }

    private function leaveRequestFor(User $user): LeaveRequest
    {
        return LeaveRequest::create([
            'user_id' => $user->id,
            'leave_type_id' => $this->leaveType()->id,
            'start_date' => '2026-12-21',
            'end_date' => '2026-12-22',
            'days' => 2,
            'reason' => 'Urusan keluarga',
            'status' => LeaveRequest::STATUS_APPROVED,
            'decided_at' => now(),
        ]);
    }

    public function test_channels_follow_config_defaults(): void
    {
        $user = User::factory()->create();
        $service = app(NotificationPreferenceService::class);

        $this->assertSame(['database', 'mail'], $service->channelsFor($user, 'leave.submitted'));
        $this->assertSame(['database'], $service->channelsFor($user, 'memo.published'));
        $this->assertSame(['database', 'mail'], $service->channelsFor($user, 'leave.decided'));
    }

    public function test_user_override_controls_channels(): void
    {
        $user = User::factory()->create();
        $service = app(NotificationPreferenceService::class);

        NotificationPreference::create([
            'user_id' => $user->id,
            'event_key' => 'leave.submitted',
            'via_database' => true,
            'via_mail' => false,
        ]);

        $this->assertSame(['database'], $service->channelsFor($user, 'leave.submitted'));

        NotificationPreference::where('user_id', $user->id)->update([
            'via_database' => false,
            'via_mail' => true,
        ]);
        $service->clearCache($user->id);

        $this->assertSame(['mail'], $service->channelsFor($user, 'leave.submitted'));
    }

    public function test_locked_event_cannot_be_disabled(): void
    {
        $user = User::factory()->create();
        $service = app(NotificationPreferenceService::class);

        NotificationPreference::create([
            'user_id' => $user->id,
            'event_key' => 'leave.decided',
            'via_database' => false,
            'via_mail' => false,
        ]);

        $this->assertSame(['database', 'mail'], $service->channelsFor($user, 'leave.decided'));

        $service->updateForUser($user, [
            'leave.decided' => ['via_database' => false, 'via_mail' => false],
        ]);

        $preference = NotificationPreference::where('user_id', $user->id)
            ->where('event_key', 'leave.decided')
            ->firstOrFail();

        $this->assertTrue($preference->via_database);
        $this->assertTrue($preference->via_mail);
        $this->assertSame(['database', 'mail'], $service->channelsFor($user->fresh(), 'leave.decided'));
    }

    public function test_memo_published_notifies_only_users_with_access_and_excludes_actor(): void
    {
        Storage::fake('local');
        Notification::fake();

        $actor = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();
        $withAccess = User::factory()->create();
        $withoutAccess = User::factory()->create();
        $inactiveWithAccess = User::factory()->inactive()->create();

        ModuleUser::create(['user_id' => $withAccess->id, 'module' => 'memo', 'can_view' => true]);
        ModuleUser::create(['user_id' => $inactiveWithAccess->id, 'module' => 'memo', 'can_view' => true]);

        $this->actingAs($actor)->post(route('admin.memos.store'), [
            'mode' => 'upload',
            'ref_no' => 'LYSM/MEMO/2026/100',
            'title' => 'Memo Ujian',
            'memo_date' => '2026-12-18',
            'category' => 'HR',
            'file' => UploadedFile::fake()->create('memo.pdf', 50, 'application/pdf'),
        ])->assertRedirect();

        Notification::assertSentTo($otherAdmin, MemoPublishedNotification::class);
        Notification::assertSentTo($withAccess, MemoPublishedNotification::class);
        Notification::assertNotSentTo($actor, MemoPublishedNotification::class);
        Notification::assertNotSentTo($withoutAccess, MemoPublishedNotification::class);
        Notification::assertNotSentTo($inactiveWithAccess, MemoPublishedNotification::class);
    }

    public function test_notification_content_uses_recipient_locale(): void
    {
        app()->setLocale('ms');

        $english = User::factory()->create(['locale' => 'en']);
        $malay = User::factory()->create(['locale' => 'ms']);
        $notification = new LeaveRequestDecidedNotification($this->leaveRequestFor($malay));

        $englishData = $notification->toArray($english);
        $malayData = $notification->toArray($malay);

        $this->assertSame('Leave Request Approved', $englishData['title']);
        $this->assertSame('Permohonan Cuti Diluluskan', $malayData['title']);
        $this->assertNotSame($englishData['body'], $malayData['body']);
        $this->assertSame('ms', app()->getLocale());
    }

    public function test_notification_payload_uses_standard_shape(): void
    {
        $user = User::factory()->create(['locale' => 'en']);
        $data = (new LeaveRequestDecidedNotification($this->leaveRequestFor($user)))->toArray($user);

        foreach (['event', 'title', 'body', 'url', 'icon', 'module'] as $key) {
            $this->assertArrayHasKey($key, $data);
        }

        $this->assertSame('leave.decided', $data['event']);
        $this->assertSame('leave', $data['module']);
        $this->assertSame('calendar-days', $data['icon']);
    }

    public function test_client_helpdesk_mail_is_always_sent_and_bypasses_preferences(): void
    {
        $ticket = $this->createMock(\App\Models\Ticket::class);
        $notification = new TicketCreatedConfirmation($ticket);

        $this->assertSame(['mail'], $notification->via(new AnonymousNotifiable));
    }

    public function test_notification_is_queued_for_mail(): void
    {
        $user = User::factory()->create();

        $this->assertInstanceOf(
            ShouldQueue::class,
            new LeaveRequestSubmittedNotification($this->leaveRequestFor($user))
        );
    }

    public function test_internal_mail_is_branded_with_layersoft_theme(): void
    {
        $user = User::factory()->create(['locale' => 'en']);
        $mail = (new LeaveRequestDecidedNotification($this->leaveRequestFor($user)))->toMail($user);
        $html = (string) $mail->render();

        $this->assertStringStartsWith('[Layersoft] ', $mail->subject);
        $this->assertStringContainsString(config('company.name'), $html);
        $this->assertStringContainsString('Layersoft', $html);
        $this->assertStringContainsString(route('settings.notifications.edit'), $html);
    }

    public function test_client_mail_is_branded_without_internal_settings_link(): void
    {
        $category = \App\Models\TicketCategory::create([
            'name_en' => 'General',
            'name_ms' => 'Umum',
            'is_active' => true,
            'sort_order' => 0,
        ]);
        $ticket = \App\Models\Ticket::create([
            'number' => 'TKT-0001',
            'token' => str_repeat('a', 48),
            'subject' => 'Cannot login',
            'description' => 'Help',
            'category_id' => $category->id,
            'requester_name' => 'Client Name',
            'requester_email' => 'client@example.test',
            'locale' => 'en',
        ]);

        $mail = (new TicketCreatedConfirmation($ticket))->toMail(new AnonymousNotifiable);
        $html = (string) $mail->render();

        $this->assertStringStartsWith('[Layersoft] ', $mail->subject);
        $this->assertStringContainsString(config('company.name'), $html);
        $this->assertStringNotContainsString(route('settings.notifications.edit'), $html);
    }

    public function test_project_notification_respects_user_preferences(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        ModuleUser::create(['user_id' => $owner->id, 'module' => 'project', 'can_view' => true]);
        ModuleUser::create(['user_id' => $member->id, 'module' => 'project', 'can_view' => true]);

        $board = \App\Models\Board::create([
            'name' => 'Board', 'description' => null, 'color' => 'brand',
            'owner_id' => $owner->id, 'is_archived' => false,
        ]);
        $list = \App\Models\BoardList::create(['board_id' => $board->id, 'name' => 'To Do', 'position' => 0, 'is_archived' => false]);
        $card = \App\Models\Card::create(['board_list_id' => $list->id, 'title' => 'Card', 'position' => 0, 'created_by' => $owner->id]);

        NotificationPreference::create([
            'user_id' => $member->id,
            'event_key' => 'project.card_assigned',
            'via_database' => true,
            'via_mail' => false,
        ]);

        $notification = new CardAssignedNotification($card, $owner);

        $this->assertSame(['database'], $notification->via($member));
    }
}
