<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\BoardList;
use App\Models\Card;
use App\Models\ModuleUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectModuleTest extends TestCase
{
    use RefreshDatabase;

    private function grantProject(User $user): void
    {
        ModuleUser::updateOrCreate(
            ['user_id' => $user->id, 'module' => 'project'],
            ['can_view' => true]
        );
    }

    private function makeBoard(User $owner, array $attrs = []): Board
    {
        $board = Board::create(array_merge([
            'name' => 'Board A',
            'description' => 'Desc',
            'color' => 'brand',
            'owner_id' => $owner->id,
            'is_archived' => false,
        ], $attrs));
        $board->members()->attach($owner->id, ['role' => 'owner']);
        return $board;
    }

    public function test_non_member_cannot_access_board_but_admin_can(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $outsider = User::factory()->create();
        $this->grantProject($owner);
        $this->grantProject($member);
        $this->grantProject($outsider);

        $board = $this->makeBoard($owner, ['name' => 'Rahsia']);
        $board->members()->attach($member->id, ['role' => 'member']);

        $this->actingAs($member)->get(route('projects.boards.show', $board))->assertOk()->assertSee('Rahsia');
        $this->actingAs($outsider)->get(route('projects.boards.show', $board))->assertForbidden();
        $this->actingAs($outsider)->get(route('modules.project'))->assertOk()->assertDontSee('Rahsia');

        $this->actingAs($admin)->get(route('projects.boards.show', $board))->assertOk()->assertSee('Rahsia');
        $this->actingAs($admin)->get(route('modules.project'))->assertOk()->assertSee('Rahsia');
    }

    public function test_only_admin_or_owner_can_manage_members_and_archive_board(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $other = User::factory()->create();
        $this->grantProject($owner);
        $this->grantProject($member);
        $this->grantProject($other);

        $board = $this->makeBoard($owner);
        $board->members()->attach($member->id, ['role' => 'member']);

        $this->actingAs($member)->post(route('projects.boards.members.store', $board), ['user_id' => $other->id])->assertForbidden();
        $this->actingAs($member)->post(route('projects.boards.archive', $board), ['archived' => 1])->assertForbidden();

        $this->actingAs($owner)->post(route('projects.boards.members.store', $board), ['user_id' => $other->id])->assertRedirect();
        $this->assertDatabaseHas('board_members', ['board_id' => $board->id, 'user_id' => $other->id]);

        $this->actingAs($owner)->post(route('projects.boards.archive', $board), ['archived' => 1])->assertRedirect();
        $this->assertTrue($board->fresh()->is_archived);
    }

    public function test_create_board_with_basic_template_creates_four_lists(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('projects.boards.store'), [
            'name' => 'Projek Baru',
            'description' => 'Test',
            'color' => 'brand',
            'template' => 'basic',
        ]);

        $board = Board::where('name', 'Projek Baru')->firstOrFail();
        $response->assertRedirect(route('projects.boards.show', $board));

        $lists = $board->lists()->orderBy('position')->get();
        $this->assertCount(4, $lists);
        $this->assertSame([0,1,2,3], $lists->pluck('position')->all());
        $expected = [
            __('projects.list_todo'),
            __('projects.list_doing'),
            __('projects.list_review'),
            __('projects.list_done'),
        ];
        $this->assertSame($expected, $lists->pluck('name')->all());
    }

    public function test_move_card_between_lists_and_reorder_persists_positions(): void
    {
        $owner = User::factory()->create();
        $this->grantProject($owner);
        $board = $this->makeBoard($owner);
        $listA = BoardList::create(['board_id' => $board->id, 'name' => 'A', 'position' => 0]);
        $listB = BoardList::create(['board_id' => $board->id, 'name' => 'B', 'position' => 1]);

        $c1 = Card::create(['board_list_id' => $listA->id, 'title' => 'C1', 'position' => 0, 'created_by' => $owner->id]);
        $c2 = Card::create(['board_list_id' => $listA->id, 'title' => 'C2', 'position' => 1, 'created_by' => $owner->id]);
        $c3 = Card::create(['board_list_id' => $listA->id, 'title' => 'C3', 'position' => 2, 'created_by' => $owner->id]);

        // Move C3 to top of A
        $this->actingAs($owner)->postJson(route('projects.cards.move', $c3), ['board_list_id' => $listA->id, 'position' => 0])->assertOk();
        $this->assertSame(['C3','C1','C2'], $listA->cards()->orderBy('position')->pluck('title')->all());

        // Move C1 to middle
        $this->actingAs($owner)->postJson(route('projects.cards.move', $c1), ['board_list_id' => $listA->id, 'position' => 1])->assertOk();
        $this->assertSame(['C3','C1','C2'], $listA->cards()->orderBy('position')->pluck('title')->all());

        // Move C2 to bottom (position beyond end clamps)
        $this->actingAs($owner)->postJson(route('projects.cards.move', $c2), ['board_list_id' => $listA->id, 'position' => 99])->assertOk();
        $this->assertSame(['C3','C1','C2'], $listA->cards()->orderBy('position')->pluck('title')->all());

        // Move C1 to empty list B
        $this->actingAs($owner)->postJson(route('projects.cards.move', $c1), ['board_list_id' => $listB->id, 'position' => 0])->assertOk();
        $this->assertSame(['C3','C2'], $listA->fresh()->cards()->orderBy('position')->pluck('title')->all());
        $this->assertSame([0,1], $listA->fresh()->cards()->orderBy('position')->pluck('position')->all());
        $this->assertSame(['C1'], $listB->fresh()->cards()->orderBy('position')->pluck('title')->all());
        $this->assertSame(0, $c1->fresh()->position);

        // Move C3 to top of B (which now has C1)
        $this->actingAs($owner)->postJson(route('projects.cards.move', $c3), ['board_list_id' => $listB->id, 'position' => 0])->assertOk();
        $this->assertSame(['C3','C1'], $listB->fresh()->cards()->orderBy('position')->pluck('title')->all());
    }

    public function test_cannot_move_card_to_list_in_another_board(): void
    {
        $owner = User::factory()->create();
        $this->grantProject($owner);
        $board1 = $this->makeBoard($owner, ['name' => 'B1']);
        $board2 = $this->makeBoard($owner, ['name' => 'B2']);
        $list1 = BoardList::create(['board_id' => $board1->id, 'name' => 'L1', 'position' => 0]);
        $list2 = BoardList::create(['board_id' => $board2->id, 'name' => 'L2', 'position' => 0]);
        $card = Card::create(['board_list_id' => $list1->id, 'title' => 'Card', 'position' => 0, 'created_by' => $owner->id]);

        $this->actingAs($owner)->postJson(route('projects.cards.move', $card), [
            'board_list_id' => $list2->id,
            'position' => 0,
        ])->assertStatus(422);

        $this->assertSame($list1->id, $card->fresh()->board_list_id);
    }

    public function test_card_member_must_be_board_member(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $outsider = User::factory()->create();
        $this->grantProject($owner);
        $board = $this->makeBoard($owner);
        $board->members()->attach($member->id, ['role' => 'member']);
        $list = BoardList::create(['board_id' => $board->id, 'name' => 'L', 'position' => 0]);
        $card = Card::create(['board_list_id' => $list->id, 'title' => 'Card', 'position' => 0, 'created_by' => $owner->id]);

        $this->actingAs($owner)->patchJson(route('projects.cards.update', $card), [
            'member_ids' => [$member->id, $outsider->id],
        ])->assertStatus(422);

        $this->assertDatabaseMissing('card_members', ['card_id' => $card->id, 'user_id' => $outsider->id]);
    }

    public function test_archive_and_restore_card_and_list(): void
    {
        $owner = User::factory()->create();
        $this->grantProject($owner);
        $board = $this->makeBoard($owner);
        $list = BoardList::create(['board_id' => $board->id, 'name' => 'L', 'position' => 0]);
        $card = Card::create(['board_list_id' => $list->id, 'title' => 'Card', 'position' => 0, 'created_by' => $owner->id]);

        $this->actingAs($owner)->post(route('projects.cards.archive', $card))->assertRedirect();
        $this->assertTrue($card->fresh()->is_archived);
        $this->actingAs($owner)->post(route('projects.cards.restore', $card))->assertRedirect();
        $this->assertFalse($card->fresh()->is_archived);

        $this->actingAs($owner)->post(route('projects.lists.archive', $list))->assertRedirect();
        $this->assertTrue($list->fresh()->is_archived);
        $this->actingAs($owner)->post(route('projects.lists.restore', $list))->assertRedirect();
        $this->assertFalse($list->fresh()->is_archived);
    }

    public function test_admin_sees_create_board_button_on_projects_index(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('modules.project'))
            ->assertOk()
            ->assertSee(__('projects.create_board'))
            ->assertSee('open-modal');
    }

    public function test_regular_user_does_not_see_create_board_button(): void
    {
        $user = User::factory()->create();
        $this->grantProject($user);

        $this->actingAs($user)
            ->get(route('modules.project'))
            ->assertOk()
            ->assertDontSee(__('projects.create_board'));
    }

    public function test_translation_keys_are_in_sync(): void
    {
        $en = array_keys(json_decode(file_get_contents(base_path('lang/en.json')), true));
        $ms = array_keys(json_decode(file_get_contents(base_path('lang/ms.json')), true));
        sort($en); sort($ms);
        $this->assertSame($en, $ms);
    }
}
