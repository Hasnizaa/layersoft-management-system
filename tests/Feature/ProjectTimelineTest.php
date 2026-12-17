<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\BoardActivity;
use App\Models\BoardList;
use App\Models\BoardMilestone;
use App\Models\Card;
use App\Models\ModuleUser;
use App\Models\User;
use App\Notifications\ProjectDeadlineNotification;
use App\Notifications\ProjectMilestoneNotification;
use App\Services\ProjectProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectTimelineTest extends TestCase
{
    use RefreshDatabase;

    private function grant(User $user, string ...$modules): void
    {
        foreach ($modules as $module) {
            ModuleUser::updateOrCreate(
                ['user_id' => $user->id, 'module' => $module],
                ['can_view' => true],
            );
        }
    }

    private function makeBoard(User $owner, array $attrs = []): Board
    {
        $board = Board::create(array_merge([
            'name' => 'Timeline Board',
            'description' => null,
            'color' => 'brand',
            'owner_id' => $owner->id,
            'is_archived' => false,
        ], $attrs));
        $board->members()->attach($owner->id, ['role' => 'owner']);

        return $board;
    }

    private function makeList(Board $board, string $name = 'To Do', bool $isDone = false): BoardList
    {
        return $board->lists()->create([
            'name' => $name,
            'position' => (int) $board->lists()->max('position') + 1,
            'is_archived' => false,
            'is_done_list' => $isDone,
        ]);
    }

    private function makeCard(BoardList $list, User $creator, array $attrs = []): Card
    {
        return $list->cards()->create(array_merge([
            'title' => 'Card '.($list->cards()->count() + 1),
            'position' => (int) $list->cards()->max('position') + 1,
            'created_by' => $creator->id,
            'is_archived' => false,
        ], $attrs));
    }

    public function test_board_timeline_validation_and_permissions(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $this->grant($owner, 'project');
        $this->grant($member, 'project');

        $board = $this->makeBoard($owner);
        $board->members()->attach($member->id, ['role' => 'member']);

        $payload = [
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(),
            'status' => 'active',
        ];

        $this->actingAs($member)
            ->patch(route('projects.boards.timeline', $board), $payload)
            ->assertForbidden();

        $this->actingAs($owner)
            ->patch(route('projects.boards.timeline', $board), [
                'start_date' => now()->addDays(20)->toDateString(),
                'end_date' => now()->addDays(10)->toDateString(),
                'status' => 'active',
            ])
            ->assertSessionHasErrors('end_date');

        $this->actingAs($owner)
            ->patch(route('projects.boards.timeline', $board), $payload)
            ->assertRedirect();

        $board->refresh();
        $this->assertSame($payload['start_date'], $board->start_date->toDateString());
        $this->assertSame($payload['end_date'], $board->end_date->toDateString());
        $this->assertSame('active', $board->status);
    }

    public function test_card_dates_validation_and_permissions(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $outsider = User::factory()->create();
        $this->grant($owner, 'project');
        $this->grant($member, 'project');
        $this->grant($outsider, 'project');

        $board = $this->makeBoard($owner);
        $board->members()->attach($member->id, ['role' => 'member']);
        $list = $this->makeList($board);
        $card = $this->makeCard($list, $owner);

        $this->actingAs($outsider)
            ->patchJson(route('projects.cards.dates', $card), ['due_at' => now()->addDay()->toDateTimeString()])
            ->assertForbidden();

        $this->actingAs($member)
            ->patchJson(route('projects.cards.dates', $card), [
                'start_at' => now()->addDays(3)->toDateTimeString(),
                'due_at' => now()->addDay()->toDateTimeString(),
            ])
            ->assertUnprocessable();

        $start = now()->toDateTimeString();
        $due = now()->addDays(2)->toDateTimeString();

        $this->actingAs($member)
            ->patchJson(route('projects.cards.dates', $card), ['start_at' => $start, 'due_at' => $due])
            ->assertOk()
            ->assertJsonPath('card.id', $card->id);

        $card->refresh();
        $this->assertSame($start, $card->start_at->toDateTimeString());
        $this->assertSame($due, $card->due_at->toDateTimeString());
        $this->assertDatabaseHas('board_activities', [
            'board_id' => $board->id,
            'card_id' => $card->id,
            'action' => 'card.dates_changed',
        ]);
    }

    public function test_card_outside_project_range_is_a_warning_not_a_block(): void
    {
        $owner = User::factory()->create();
        $this->grant($owner, 'project');
        $board = $this->makeBoard($owner, [
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(),
        ]);
        $list = $this->makeList($board);
        $card = $this->makeCard($list, $owner, [
            'start_at' => now()->subDays(5)->toDateTimeString(),
            'due_at' => now()->addDays(20)->toDateTimeString(),
        ]);

        $this->assertFalse((bool) config('projects.enforce_card_within_board_range'));

        $response = $this->actingAs($owner)
            ->getJson(route('projects.cards.show', $card))
            ->assertOk();

        $this->assertNotNull($response->json('card.range_warning'));
    }

    public function test_moving_to_done_list_sets_completed_at_and_logs_activity(): void
    {
        $owner = User::factory()->create();
        $this->grant($owner, 'project');
        $board = $this->makeBoard($owner);
        $todo = $this->makeList($board, 'To Do');
        $done = $this->makeList($board, 'Done', true);
        $card = $this->makeCard($todo, $owner);

        $this->actingAs($owner)
            ->postJson(route('projects.cards.move', $card), ['board_list_id' => $done->id, 'position' => 0])
            ->assertOk();

        $card->refresh();
        $this->assertTrue((bool) $card->is_done);
        $this->assertNotNull($card->completed_at);
        $this->assertDatabaseHas('board_activities', [
            'board_id' => $board->id,
            'card_id' => $card->id,
            'action' => 'card.completed',
        ]);

        $this->actingAs($owner)
            ->postJson(route('projects.cards.move', $card), ['board_list_id' => $todo->id, 'position' => 0])
            ->assertOk();

        $card->refresh();
        $this->assertFalse((bool) $card->is_done);
        $this->assertNull($card->completed_at);
        $this->assertDatabaseHas('board_activities', [
            'board_id' => $board->id,
            'card_id' => $card->id,
            'action' => 'card.reopened',
        ]);
    }

    public function test_manual_done_toggle_keeps_completed_at_consistent(): void
    {
        $owner = User::factory()->create();
        $this->grant($owner, 'project');
        $board = $this->makeBoard($owner);
        $list = $this->makeList($board);
        $card = $this->makeCard($list, $owner);

        $this->actingAs($owner)
            ->patchJson(route('projects.cards.update', $card), ['is_done' => true])
            ->assertOk();

        $card->refresh();
        $this->assertTrue((bool) $card->is_done);
        $this->assertNotNull($card->completed_at);

        $completed = $card->completed_at->toDateTimeString();

        $this->actingAs($owner)
            ->patchJson(route('projects.cards.update', $card), ['is_done' => false])
            ->assertOk();

        $card->refresh();
        $this->assertFalse((bool) $card->is_done);
        $this->assertNull($card->completed_at);

        $this->actingAs($owner)
            ->patchJson(route('projects.cards.update', $card), ['is_done' => true])
            ->assertOk();

        $card->refresh();
        $this->assertTrue((bool) $card->is_done);
        $this->assertNotNull($card->completed_at);
    }

    public function test_progress_and_all_health_cases_including_boundary(): void
    {
        $owner = User::factory()->create();
        $service = app(ProjectProgressService::class);

        $completed = $this->makeBoard($owner, ['status' => 'completed']);
        $this->assertSame('completed', $service->forBoard($completed)['health']);

        $overdue = $this->makeBoard($owner, [
            'start_date' => now()->subDays(20)->toDateString(),
            'end_date' => now()->subDay()->toDateString(),
        ]);
        $this->makeCard($this->makeList($overdue), $owner);
        $this->assertSame('overdue', $service->forBoard($overdue)['health']);

        $atRisk = $this->makeBoard($owner, [
            'start_date' => now()->subDays(40)->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(),
        ]);
        $this->makeCards($this->makeList($atRisk), $owner, 10, 0);
        $this->assertSame('at_risk', $service->forBoard($atRisk)['health']);

        $onTrack = $this->makeBoard($owner, [
            'start_date' => now()->subDays(25)->toDateString(),
            'end_date' => now()->addDays(25)->toDateString(),
        ]);
        // elapsed ~50%, gap 20% => progress 30% sits exactly on the boundary.
        $this->makeCards($this->makeList($onTrack), $owner, 10, 3);
        $result = $service->forBoard($onTrack);
        $this->assertSame(30, $result['progress_percent']);
        $this->assertSame('on_track', $result['health']);

        $noTimeline = $this->makeBoard($owner);
        $this->makeCard($this->makeList($noTimeline), $owner);
        $this->assertSame('no_timeline', $service->forBoard($noTimeline)['health']);
    }

    public function test_milestone_crud_permissions(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $this->grant($owner, 'project');
        $this->grant($member, 'project');

        $board = $this->makeBoard($owner);
        $board->members()->attach($member->id, ['role' => 'member']);

        $payload = ['title' => 'Launch', 'due_date' => now()->addDays(5)->toDateString()];

        $this->actingAs($member)
            ->post(route('projects.boards.milestones.store', $board), $payload)
            ->assertForbidden();

        $this->actingAs($owner)
            ->post(route('projects.boards.milestones.store', $board), $payload)
            ->assertRedirect();

        $milestone = BoardMilestone::where('board_id', $board->id)->firstOrFail();
        $this->assertSame('Launch', $milestone->title);

        $this->actingAs($member)
            ->patch(route('projects.milestones.update', $milestone), ['is_done' => true])
            ->assertForbidden();

        $this->actingAs($owner)
            ->patch(route('projects.milestones.update', $milestone), ['is_done' => true])
            ->assertRedirect();
        $this->assertTrue((bool) $milestone->fresh()->is_done);

        $this->actingAs($member)
            ->delete(route('projects.milestones.destroy', $milestone))
            ->assertForbidden();

        $this->actingAs($owner)
            ->delete(route('projects.milestones.destroy', $milestone))
            ->assertRedirect();
        $this->assertDatabaseMissing('board_milestones', ['id' => $milestone->id]);
    }

    public function test_dashboards_expose_health_summary_and_upcoming_project_items(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $this->grant($member, 'project');

        $board = $this->makeBoard($member, [
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->addDays(6)->toDateString(),
        ]);

        $milestone = $board->milestones()->create([
            'title' => 'Review',
            'due_date' => now()->addDays(3)->toDateString(),
            'created_by' => $member->id,
        ]);
        $card = $this->makeCard($this->makeList($board), $member, [
            'due_at' => now()->addDays(5)->toDateTimeString(),
        ]);
        $card->members()->attach($member->id);

        $adminData = $this->actingAs($admin)->get(route('dashboard'))->assertOk()->viewData('projectHealthSummary');
        $this->assertArrayHasKey('on_track', $adminData);
        $this->assertArrayHasKey('at_risk', $adminData);
        $this->assertArrayHasKey('overdue', $adminData);
        $this->assertSame(1, array_sum($adminData));

        $userResponse = $this->actingAs($member)->get(route('dashboard'))->assertOk();
        $this->assertTrue(collect($userResponse->viewData('upcomingMilestones'))->contains('id', $milestone->id));
        $this->assertTrue(collect($userResponse->viewData('myDueSoonCards'))->contains('id', $card->id));
    }

    public function test_timeline_view_toggle_preserves_board_filters(): void
    {
        $owner = User::factory()->create();
        $this->grant($owner, 'project');
        $board = $this->makeBoard($owner);
        $label = $board->labels()->create(['name' => 'Urgent', 'color' => 'red']);

        $response = $this->actingAs($owner)->get(route('projects.boards.show', $board).'?view=timeline&q=alpha&member=me&label='.$label->id.'&due=week');
        $response->assertOk();

        $this->assertSame('timeline', $response->viewData('viewMode'));
        $this->assertSame([
            'q' => 'alpha',
            'member' => 'me',
            'label' => (string) $label->id,
            'due' => 'week',
        ], $response->viewData('filters'));
    }

    public function test_calendar_project_scope_and_event_format(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->grant($owner, 'calendar');
        $this->grant($other, 'calendar');

        $board = $this->makeBoard($owner, [
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(),
        ]);
        $milestone = $board->milestones()->create([
            'title' => 'Sign off',
            'due_date' => now()->addDays(4)->toDateString(),
            'created_by' => $owner->id,
        ]);
        $list = $this->makeList($board);
        $card = $this->makeCard($list, $owner, ['due_at' => now()->addDays(2)->toDateTimeString()]);
        $card->members()->attach($owner->id);

        $params = [
            'start' => now()->startOfMonth()->toDateString(),
            'end' => now()->endOfMonth()->toDateString(),
        ];

        $ownerEvents = collect($this->actingAs($owner)->getJson(route('calendar.events', $params))->assertOk()->json());
        $ownerIds = $ownerEvents->pluck('id')->all();
        $this->assertContains('project-board-'.$board->id, $ownerIds);
        $this->assertContains('project-milestone-'.$milestone->id, $ownerIds);
        $this->assertNotContains('project-card-'.$card->id, $ownerIds);

        $projectEvent = $ownerEvents->firstWhere('id', 'project-board-'.$board->id);
        $this->assertSame(__('projects.project_event_title', ['name' => $board->name]), $projectEvent['title']);
        $this->assertTrue($projectEvent['allDay']);
        $this->assertSame(now()->addDays(11)->toDateString(), $projectEvent['end']);

        $otherEvents = $this->actingAs($other)->getJson(route('calendar.events', $params))->assertOk()->json();
        $this->assertNotContains('project-board-'.$board->id, collect($otherEvents)->pluck('id')->all());
        $this->assertNotContains('project-milestone-'.$milestone->id, collect($otherEvents)->pluck('id')->all());

        $adminEvents = collect($this->actingAs($admin)->getJson(route('calendar.events', $params))->assertOk()->json());
        $this->assertContains('project-board-'.$board->id, $adminEvents->pluck('id')->all());
        $this->assertNotContains('project-card-'.$card->id, $adminEvents->pluck('id')->all());

        $withCards = ['include_project_cards' => 1] + $params;
        $this->assertContains(
            'project-card-'.$card->id,
            collect($this->actingAs($owner)->getJson(route('calendar.events', $withCards))->assertOk()->json())->pluck('id')->all()
        );
        $this->assertNotContains(
            'project-card-'.$card->id,
            collect($this->actingAs($other)->getJson(route('calendar.events', $withCards))->assertOk()->json())->pluck('id')->all()
        );
        $this->assertContains(
            'project-card-'.$card->id,
            collect($this->actingAs($admin)->getJson(route('calendar.events', $withCards))->assertOk()->json())->pluck('id')->all()
        );
    }

    public function test_project_and_milestone_reminders_are_sent_once_per_phase(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $board = $this->makeBoard($member, [
            'start_date' => now()->subDays(2)->toDateString(),
            'end_date' => now()->addDays(7)->toDateString(),
        ]);
        $milestone = $board->milestones()->create([
            'title' => 'Delivery',
            'due_date' => now()->addDays(3)->toDateString(),
            'created_by' => $member->id,
        ]);

        $this->artisan('projects:notify-due')->assertSuccessful();
        $this->artisan('projects:notify-due')->assertSuccessful();

        foreach ([$member, $admin] as $recipient) {
            $this->assertSame(1, $recipient->fresh()->notifications()
                ->where('type', ProjectMilestoneNotification::class)
                ->where('data->milestone_id', $milestone->id)
                ->where('data->phase', 'due_soon')->count());
            $this->assertSame(1, $recipient->fresh()->notifications()
                ->where('type', ProjectDeadlineNotification::class)
                ->where('data->board_deadline_id', $board->id)
                ->where('data->phase', 'due_soon')->count());
        }

        $milestone->update(['due_date' => now()->subDay()->toDateString()]);
        $board->update(['end_date' => now()->subDay()->toDateString()]);

        $this->artisan('projects:notify-due')->assertSuccessful();
        $this->artisan('projects:notify-due')->assertSuccessful();

        foreach ([$member, $admin] as $recipient) {
            $this->assertSame(1, $recipient->fresh()->notifications()
                ->where('type', ProjectMilestoneNotification::class)
                ->where('data->milestone_id', $milestone->id)
                ->where('data->phase', 'overdue')->count());
            $this->assertSame(1, $recipient->fresh()->notifications()
                ->where('type', ProjectDeadlineNotification::class)
                ->where('data->board_deadline_id', $board->id)
                ->where('data->phase', 'overdue')->count());
        }
    }

    public function test_board_index_supports_status_health_filters_and_sort(): void
    {
        $owner = User::factory()->create();
        $this->grant($owner, 'project');
        $board = $this->makeBoard($owner, [
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
            'status' => 'active',
        ]);
        $this->makeCards($this->makeList($board), $owner, 2, 0);

        $this->actingAs($owner)
            ->get(route('modules.project', [
                'status' => 'active',
                'health' => 'on_track',
                'sort' => 'name',
            ]))
            ->assertOk()
            ->assertViewHas('boardProgress');
    }

    private function makeCards(BoardList $list, User $creator, int $total, int $done): void
    {
        for ($i = 0; $i < $total; $i++) {
            $this->makeCard($list, $creator, [
                'is_done' => $i < $done,
                'completed_at' => $i < $done ? now() : null,
            ]);
        }
    }
}
