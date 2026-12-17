<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\BoardList;
use App\Models\Card;
use App\Models\CardComment;
use App\Models\Checklist;
use App\Models\ChecklistItem;
use App\Models\ModuleUser;
use App\Models\User;
use App\Notifications\CardAssignedNotification;
use App\Notifications\CardCommentNotification;
use App\Notifications\CardDueSoonNotification;
use App\Notifications\CardOverdueNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjectModuleP2Test extends TestCase
{
    use RefreshDatabase;

    private function grantProject(User $user): void
    {
        ModuleUser::updateOrCreate(['user_id' => $user->id, 'module' => 'project'], ['can_view' => true]);
    }

    private function makeBoard(User $owner): array
    {
        $board = Board::create(['name' => 'Board', 'description' => null, 'color' => 'brand', 'owner_id' => $owner->id, 'is_archived' => false]);
        $board->members()->attach($owner->id, ['role' => 'owner']);
        $list = BoardList::create(['board_id' => $board->id, 'name' => 'To Do', 'position' => 0, 'is_archived' => false]);
        $card = Card::create(['board_list_id' => $list->id, 'title' => 'Card 1', 'position' => 0, 'created_by' => $owner->id]);
        return [$board, $list, $card];
    }

    public function test_checklist_progress_is_calculated(): void
    {
        $owner = User::factory()->create();
        $this->grantProject($owner);
        [$board, $list, $card] = $this->makeBoard($owner);

        $this->actingAs($owner)->postJson(route('projects.cards.checklists.store', $card), ['title' => 'QA'])->assertOk();
        $checklist = Checklist::first();
        $this->actingAs($owner)->postJson(route('projects.checklists.items.store', $checklist), ['content' => 'Item A'])->assertOk();
        $this->actingAs($owner)->postJson(route('projects.checklists.items.store', $checklist), ['content' => 'Item B'])->assertOk();
        $item = ChecklistItem::first();

        $res = $this->actingAs($owner)->patchJson(route('projects.checklist-items.update', $item), ['is_done' => true])->assertOk();
        $this->assertSame(1, $res->json('card.checklist_done'));
        $this->assertSame(2, $res->json('card.checklist_total'));
    }

    public function test_comment_permissions(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $other = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $this->grantProject($owner);
        $this->grantProject($member);
        $this->grantProject($other);
        [$board, $list, $card] = $this->makeBoard($owner);
        $board->members()->attach($member->id, ['role' => 'member']);

        $this->actingAs($member)->postJson(route('projects.cards.comments.store', $card), ['body' => 'Hello'])->assertOk();
        CardComment::first();

        $ownerComment = CardComment::create(['card_id' => $card->id, 'user_id' => $owner->id, 'body' => 'Owner']);
        $this->actingAs($member)->patchJson(route('projects.comments.update', $ownerComment), ['body' => 'Hacked'])->assertForbidden();
        $this->actingAs($member)->deleteJson(route('projects.comments.destroy', $ownerComment))->assertForbidden();

        $this->actingAs($owner)->patchJson(route('projects.comments.update', $ownerComment), ['body' => 'Edited'])->assertOk();
        $this->assertSame('Edited', $ownerComment->fresh()->body);

        $this->actingAs($admin)->deleteJson(route('projects.comments.destroy', $ownerComment))->assertOk();
        $this->assertDatabaseMissing('card_comments', ['id' => $ownerComment->id]);

        $this->actingAs($other)->postJson(route('projects.cards.comments.store', $card), ['body' => 'Nope'])->assertForbidden();
    }

    public function test_attachment_validation_and_board_access(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $outsider = User::factory()->create();
        $this->grantProject($owner);
        $this->grantProject($outsider);
        [$board, $list, $card] = $this->makeBoard($owner);

        $bad = UploadedFile::fake()->create('script.exe', 10, 'application/octet-stream');
        $this->actingAs($owner)->postJson(route('projects.cards.attachments.store', $card), ['file' => $bad])->assertStatus(422);

        $big = UploadedFile::fake()->create('big.pdf', 12000, 'application/pdf');
        $this->actingAs($owner)->postJson(route('projects.cards.attachments.store', $card), ['file' => $big])->assertStatus(422);

        $ok = UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf');
        $res = $this->actingAs($owner)->postJson(route('projects.cards.attachments.store', $card), ['file' => $ok])->assertOk();
        $attachmentId = $res->json('card.attachments.0.id');
        $this->assertNotNull($attachmentId);

        $this->actingAs($outsider)->get(route('projects.attachments.download', $attachmentId))->assertForbidden();
        $this->actingAs($owner)->get(route('projects.attachments.download', $attachmentId))->assertOk();
    }

    public function test_activity_is_logged_for_card_actions(): void
    {
        $owner = User::factory()->create();
        $this->grantProject($owner);
        [$board, $list, $card] = $this->makeBoard($owner);

        $list2 = BoardList::create(['board_id' => $board->id, 'name' => 'Done', 'position' => 1, 'is_archived' => false]);
        $this->actingAs($owner)->postJson(route('projects.cards.move', $card), ['board_list_id' => $list2->id, 'position' => 0])->assertOk();

        $this->assertDatabaseHas('board_activities', ['board_id' => $board->id, 'card_id' => $card->id, 'action' => 'card.moved']);
    }

    public function test_notifications_are_sent_to_correct_recipients(): void
    {
        Notification::fake();
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $this->grantProject($owner);
        $this->grantProject($member);
        [$board, $list, $card] = $this->makeBoard($owner);
        $board->members()->attach($member->id, ['role' => 'member']);

        $this->actingAs($owner)->patchJson(route('projects.cards.update', $card), ['member_ids' => [$member->id, $owner->id]])->assertOk();
        Notification::assertSentTo($member, CardAssignedNotification::class);
        Notification::assertNotSentTo($owner, CardAssignedNotification::class);

        $this->actingAs($owner)->postJson(route('projects.cards.comments.store', $card), ['body' => 'Ping'])->assertOk();
        Notification::assertSentTo($member, CardCommentNotification::class);
    }

    public function test_due_notifications_are_not_repeated_per_phase(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $this->grantProject($owner);
        $this->grantProject($member);
        [$board, $list, $card] = $this->makeBoard($owner);
        $board->members()->attach($member->id, ['role' => 'member']);
        $card->members()->sync([$member->id]);
        $card->update(['due_at' => now()->addHours(2), 'is_done' => false]);

        config(['mail.default' => 'array']);

        $this->artisan('projects:notify-due')->assertSuccessful();
        $this->artisan('projects:notify-due')->assertSuccessful();
        $count = $member->fresh()->notifications()->where('type', CardDueSoonNotification::class)->where('data->card_id', $card->id)->where('data->phase', 'due_soon')->count();
        $this->assertSame(1, $count);

        $card->update(['due_at' => now()->subHour()]);
        $this->artisan('projects:notify-due')->assertSuccessful();
        $this->artisan('projects:notify-due')->assertSuccessful();
        $over = $member->fresh()->notifications()->where('type', CardOverdueNotification::class)->where('data->card_id', $card->id)->where('data->phase', 'overdue')->count();
        $this->assertSame(1, $over);
    }

    public function test_calendar_provider_scopes_project_due_dates(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->grantProject($owner);
        $this->grantProject($other);
        ModuleUser::updateOrCreate(['user_id' => $owner->id, 'module' => 'calendar'], ['can_view' => true]);
        ModuleUser::updateOrCreate(['user_id' => $other->id, 'module' => 'calendar'], ['can_view' => true]);
        [$board, $list, $card] = $this->makeBoard($owner);
        $card->update(['due_at' => now()->addDay()]);
        $card->members()->attach($owner->id);

        $start = now()->startOfMonth()->toDateString();
        $end = now()->endOfMonth()->toDateString();

        // Card events are opt-in; the calendar page sends this flag when the
        // "Show project cards" toggle is enabled.
        $query = ['start' => $start, 'end' => $end, 'include_project_cards' => 1];

        $defaultRes = $this->actingAs($owner)->getJson(route('calendar.events', ['start' => $start, 'end' => $end]))->assertOk();
        $this->assertNotContains('project-card-'.$card->id, collect($defaultRes->json())->pluck('id')->all());

        $ownerRes = $this->actingAs($owner)->getJson(route('calendar.events', $query))->assertOk();
        $ownerIds = collect($ownerRes->json())->pluck('id')->all();
        $this->assertContains('project-card-'.$card->id, $ownerIds);

        $otherRes = $this->actingAs($other)->getJson(route('calendar.events', $query))->assertOk();
        $otherIds = collect($otherRes->json())->pluck('id')->all();
        $this->assertNotContains('project-card-'.$card->id, $otherIds);

        $adminRes = $this->actingAs($admin)->getJson(route('calendar.events', $query))->assertOk();
        $adminIds = collect($adminRes->json())->pluck('id')->all();
        $this->assertContains('project-card-'.$card->id, $adminIds);
    }
}
