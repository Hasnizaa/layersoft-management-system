<?php

namespace App\Services;

use App\Models\Board;
use App\Models\BoardActivity;
use App\Models\BoardLabel;
use App\Models\BoardList;
use App\Models\Card;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BoardService
{
    public function __construct(private readonly ActivityLogger $activity) {}

    public function paginateForUser(User $user, ?string $search, bool $archived = false, int $perPage = 12, ?string $status = null, ?string $health = null, string $sort = 'end_date'): LengthAwarePaginator
    {
        $query = Board::query()
            ->with([
                'owner:id,name',
                'lists' => fn ($q) => $q->where('is_archived', false)->select('id', 'board_id', 'is_done_list', 'is_archived', 'position'),
                'lists.cards' => fn ($q) => $q->where('is_archived', false)->select('id', 'board_list_id', 'is_done', 'is_archived', 'due_at'),
            ])
            ->withCount([
                'members',
                'lists as active_cards_count' => function ($q) {
                    $q->join('cards', 'cards.board_list_id', '=', 'board_lists.id')
                        ->where('board_lists.is_archived', false)
                        ->where('cards.is_archived', false);
                },
            ])
            ->when(! $user->is_admin, function ($q) use ($user) {
                $q->whereHas('members', fn ($m) => $m->where('users.id', $user->id));
            })
            ->where('is_archived', $archived)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($search !== null && trim($search) !== '', function ($q) use ($search) {
                $term = '%'.trim($search).'%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', $term)->orWhere('description', 'like', $term);
                });
            });

        if ($sort === 'name') {
            $query->orderBy('name');
        } elseif ($sort === 'updated_at') {
            $query->orderByDesc('updated_at');
        } else {
            // end_date: nulls last, then nearest end date
            $query->orderByRaw('end_date is null')->orderBy('end_date')->orderByDesc('updated_at');
        }

        $paginator = $query->paginate($perPage)->withQueryString();

        if ($health) {
            $progress = app(ProjectProgressService::class);
            $filtered = $paginator->getCollection()->filter(fn (Board $board) => $progress->forBoard($board)['health'] === $health)->values();
            $paginator->setCollection($filtered);
        }

        return $paginator;
    }

    public function create(User $owner, array $data): Board
    {
        return DB::transaction(function () use ($owner, $data): Board {
            $board = Board::create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'color' => $data['color'] ?? 'brand',
                'start_date' => $data['start_date'] ?? null,
                'end_date' => $data['end_date'] ?? null,
                'status' => $data['status'] ?? 'active',
                'owner_id' => $owner->id,
                'is_archived' => false,
            ]);

            $board->members()->attach($owner->id, ['role' => 'owner']);

            $memberIds = collect($data['member_ids'] ?? [])
                ->filter(fn ($id) => is_numeric($id))
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->reject(fn ($id) => $id === $owner->id)
                ->values();

            if ($memberIds->isNotEmpty()) {
                $valid = User::query()->whereIn('id', $memberIds)->pluck('id');
                foreach ($valid as $memberId) {
                    $board->members()->syncWithoutDetaching([$memberId => ['role' => 'member']]);
                }
            }

            $template = $data['template'] ?? 'basic';
            $templateConfig = config('projects.templates.'.$template, config('projects.templates.basic', []));
            $lists = is_array($templateConfig) ? ($templateConfig['lists'] ?? $templateConfig) : [];
            $position = 0;
            foreach ($lists as $listDef) {
                // Backward compat: allow plain string list names.
                $nameKey = is_array($listDef) ? ($listDef['name_key'] ?? $listDef['name'] ?? '') : $listDef;
                $isDoneList = is_array($listDef) ? (bool) ($listDef['is_done_list'] ?? false) : false;
                $board->lists()->create([
                    'name' => __($nameKey),
                    'position' => $position++,
                    'is_archived' => false,
                    'is_done_list' => $isDoneList,
                ]);
            }

            $this->activity->log($board, $owner, 'board.created', null, ['name' => $board->name]);

            return $board;
        });
    }

    public function update(Board $board, array $data): Board
    {
        $board->update($data);
        return $board->refresh();
    }

    public function archive(Board $board, bool $archived = true): Board
    {
        $board->update(['is_archived' => $archived]);
        return $board->refresh();
    }

    public function addMember(Board $board, User $user, string $role = 'member'): void
    {
        if ($board->owner_id === $user->id) {
            $board->members()->syncWithoutDetaching([$user->id => ['role' => 'owner']]);
            return;
        }
        $board->members()->syncWithoutDetaching([$user->id => ['role' => $role]]);
    }

    public function removeMember(Board $board, User $user): void
    {
        if ($board->owner_id === $user->id) {
            throw ValidationException::withMessages(['member' => __('projects.cannot_remove_owner')]);
        }
        $board->members()->detach($user->id);
        // Also detach from cards in this board.
        $cardIds = Card::query()
            ->whereHas('boardList', fn ($q) => $q->where('board_id', $board->id))
            ->pluck('id');
        if ($cardIds->isNotEmpty()) {
            DB::table('card_members')->whereIn('card_id', $cardIds)->where('user_id', $user->id)->delete();
        }
    }

    public function createLabel(Board $board, array $data): BoardLabel
    {
        return $board->labels()->create($data);
    }

    public function updateLabel(BoardLabel $label, array $data): BoardLabel
    {
        $label->update($data);
        return $label->refresh();
    }

    public function deleteLabel(BoardLabel $label): void
    {
        $label->delete();
    }

    public function createList(Board $board, string $name, ?User $actor = null): BoardList
    {
        $max = (int) $board->lists()->max('position');
        $hasAny = $board->lists()->exists();
        $list = $board->lists()->create([
            'name' => $name,
            'position' => $hasAny ? $max + 1 : 0,
            'is_archived' => false,
            'is_done_list' => false,
        ]);
        if ($actor) {
            $this->activity->log($board, $actor, 'list.created', null, ['list' => $list->name]);
        }
        return $list;
    }

    /**
     * Move a list to a new position within the same board.
     */
    public function moveList(BoardList $list, int $targetPosition): void
    {
        DB::transaction(function () use ($list, $targetPosition): void {
            $lists = BoardList::query()
                ->where('board_id', $list->board_id)
                ->orderBy('position')
                ->lockForUpdate()
                ->get();

            $ordered = $lists->reject(fn ($l) => $l->id === $list->id)->values();
            $targetPosition = max(0, min($targetPosition, $ordered->count()));
            $ordered->splice($targetPosition, 0, [$list]);

            foreach ($ordered as $index => $item) {
                if ($item->position !== $index) {
                    $item->update(['position' => $index]);
                }
            }
        });
    }
}
