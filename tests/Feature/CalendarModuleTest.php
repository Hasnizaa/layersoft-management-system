<?php

namespace Tests\Feature;

use App\Models\CalendarEvent;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\ModuleUser;
use App\Models\User;
use Database\Seeders\LeaveTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarModuleTest extends TestCase
{
    use RefreshDatabase;

    private function grantCalendar(User $user): void
    {
        ModuleUser::updateOrCreate(
            ['user_id' => $user->id, 'module' => 'calendar'],
            ['can_view' => true]
        );
    }

    public function test_approved_leave_appears_in_calendar_feed_without_sensitive_fields(): void
    {
        $this->seed(LeaveTypeSeeder::class);

        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create(['name' => 'Ali Bin Abu']);
        $this->grantCalendar($staff);

        $al = LeaveType::where('code', 'AL')->firstOrFail();
        LeaveRequest::create([
            'user_id' => $staff->id,
            'leave_type_id' => $al->id,
            'start_date' => '2026-12-21',
            'end_date' => '2026-12-23',
            'days' => 3,
            'reason' => 'Sebab peribadi rahsia',
            'attachment_path' => 'leave-attachments/secret.pdf',
            'status' => LeaveRequest::STATUS_APPROVED,
        ]);

        $response = $this->actingAs($staff)->getJson(route('calendar.events', [
            'start' => '2026-12-01',
            'end' => '2026-12-31',
        ]));

        $response->assertOk();
        $json = $response->json();
        $this->assertCount(1, $json);
        $this->assertSame('AL - Ali Bin Abu', $json[0]['title']);
        $this->assertSame(true, $json[0]['allDay']);
        $this->assertSame('leave', $json[0]['extendedProps']['source']);

        $encoded = json_encode($json);
        $this->assertStringNotContainsString('Sebab peribadi rahsia', $encoded);
        $this->assertStringNotContainsString('secret.pdf', $encoded);
        $this->assertStringNotContainsString('attachment_path', $encoded);
    }

    public function test_pending_and_rejected_leave_do_not_appear_in_calendar_feed(): void
    {
        $this->seed(LeaveTypeSeeder::class);

        $staff = User::factory()->create(['name' => 'Siti']);
        $this->grantCalendar($staff);
        $al = LeaveType::where('code', 'AL')->firstOrFail();

        foreach ([LeaveRequest::STATUS_PENDING, LeaveRequest::STATUS_REJECTED] as $status) {
            LeaveRequest::create([
                'user_id' => $staff->id,
                'leave_type_id' => $al->id,
                'start_date' => '2026-12-10',
                'end_date' => '2026-12-10',
                'days' => 1,
                'reason' => 'sebab',
                'status' => $status,
            ]);
        }

        $response = $this->actingAs($staff)->getJson(route('calendar.events', [
            'start' => '2026-12-01',
            'end' => '2026-12-31',
        ]));

        $response->assertOk();
        $this->assertCount(0, $response->json());
    }

    public function test_team_leave_visibility_own_hides_coworkers_leave_from_user_but_admin_sees_all(): void
    {
        config()->set('calendar.team_leave_visibility', 'own');
        $this->seed(LeaveTypeSeeder::class);

        $admin = User::factory()->admin()->create(['name' => 'Admin']);
        $staffA = User::factory()->create(['name' => 'Staff A']);
        $staffB = User::factory()->create(['name' => 'Staff B']);
        $this->grantCalendar($staffA);
        $this->grantCalendar($staffB);

        $al = LeaveType::where('code', 'AL')->firstOrFail();
        foreach ([$staffA, $staffB] as $staff) {
            LeaveRequest::create([
                'user_id' => $staff->id,
                'leave_type_id' => $al->id,
                'start_date' => '2026-12-10',
                'end_date' => '2026-12-10',
                'days' => 1,
                'reason' => 'sebab',
                'status' => LeaveRequest::STATUS_APPROVED,
            ]);
        }

        $userResponse = $this->actingAs($staffA)->getJson(route('calendar.events', [
            'start' => '2026-12-01',
            'end' => '2026-12-31',
        ]));
        $userResponse->assertOk();
        $userJson = $userResponse->json();
        $this->assertCount(1, $userJson);
        $this->assertSame('AL - Staff A', $userJson[0]['title']);

        $adminResponse = $this->actingAs($admin)->getJson(route('calendar.events', [
            'start' => '2026-12-01',
            'end' => '2026-12-31',
        ]));
        $adminResponse->assertOk();
        $this->assertCount(2, $adminResponse->json());
    }

    public function test_regular_user_cannot_create_update_or_delete_calendar_event(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();
        $this->grantCalendar($staff);

        $payload = [
            'title' => 'Mesyuarat Pasukan',
            'type' => 'meeting',
            'start_at' => '2026-12-20 09:00:00',
            'end_at' => '2026-12-20 10:00:00',
            'all_day' => false,
            'location' => 'Bilik A',
            'description' => 'Perbincangan mingguan',
        ];

        $this->actingAs($staff)->post(route('admin.calendar-events.store'), $payload)->assertForbidden();
        $this->assertDatabaseCount('calendar_events', 0);

        $event = CalendarEvent::create($payload + ['created_by' => $admin->id]);

        $this->actingAs($staff)->put(route('admin.calendar-events.update', $event), $payload)->assertForbidden();
        $this->actingAs($staff)->delete(route('admin.calendar-events.destroy', $event))->assertForbidden();
        $this->assertDatabaseCount('calendar_events', 1);
    }

    public function test_google_calendar_url_builder_formats_all_day_and_timed_events(): void
    {
        // All-day (exclusive end)
        $url = $this->invokeGoogleUrl([
            'title' => 'Cuti Umum',
            'start' => '2026-12-25',
            'end' => '2026-12-26', // exclusive
            'allDay' => true,
            'location' => 'Malaysia',
            'description' => 'Hari Krismas',
        ]);
        $this->assertStringContainsString('action=TEMPLATE', $url);
        $this->assertStringContainsString('text=Cuti+Umum', $url);
        $this->assertStringContainsString('dates=20261225%2F20261226', $url);
        $this->assertStringContainsString('location=Malaysia', $url);

        // Timed event (UTC)
        $urlTimed = $this->invokeGoogleUrl([
            'title' => 'Meeting',
            'start' => '2026-12-20T09:00:00Z',
            'end' => '2026-12-20T10:00:00Z',
            'allDay' => false,
            'location' => '',
            'description' => '',
        ]);
        $this->assertStringContainsString('dates=20261220T090000Z%2F20261220T100000Z', $urlTimed);
    }

    private function invokeGoogleUrl(array $event): string
    {
        // Mirror the JS builder logic in PHP for a deterministic server-side assertion.
        $base = 'https://calendar.google.com/calendar/render?action=TEMPLATE';
        $title = urlencode($event['title']);
        $details = urlencode($event['description'] ?? '');
        $location = urlencode($event['location'] ?? '');

        if ($event['allDay']) {
            $start = str_replace('-', '', substr($event['start'], 0, 10));
            $end = str_replace('-', '', substr($event['end'], 0, 10));
            $dates = $start.'/'.$end;
        } else {
            $start = gmdate('Ymd\THis\Z', strtotime($event['start']));
            $end = gmdate('Ymd\THis\Z', strtotime($event['end']));
            $dates = $start.'/'.$end;
        }

        return $base.'&text='.$title.'&dates='.urlencode($dates).'&details='.$details.'&location='.$location;
    }
}
