<?php

namespace App\Services;

use App\Models\Board;
use App\Models\BoardList;
use App\Models\Card;
use App\Models\User;
use App\Notifications\CardAssignedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CardService
{
    public function __construct(private readonly ActivityLogger $activity) {}

    public function create(BoardList $list, User $creator, array $data): Card
    {
        $max = (int) $list->cards()->max('position');
        $hasAny = $list->cards()->exists();
        $position = $hasAny ? $max + 1 : 0;

        $card = $list->cards()->create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'position' => $position,
            'start_at' => $data['start_at'] ?? null,
            'due_at' => $data['due_at'] ?? null,
            'is_done' => (bool) ($list->is_done_list ?? false),
            'completed_at' => $list->is_done_list ? now() : null,
            'is_archived' => false,
            'created_by' => $creator->id,
        ]);

        $this->activity->log($list->board, $creator, 'card.created', $card, ['title' => $card->title, 'list' => $list->name]);

        return $card;
    }

    public function update(Card $card, User $actor, array $data): Card
    {
        $payload = [];
        foreach (['title', 'description', 'start_at', 'due_at', 'is_done', 'is_archived'] as $field) {
            if (array_key_exists($field, $data)) {
                $payload[$field] = $data[$field];
            }
        }

        // Manual done toggle updates completed_at.
        if (array_key_exists('is_done', $payload)) {
            $payload['is_done'] = (bool) $payload['is_done'];
            $payload['completed_at'] = $payload['is_done'] ? ($card->completed_at ?: now()) : null;
        }

        $before = $card->only(['title', 'start_at', 'due_at', 'is_done', 'is_archived', 'board_list_id']);
        if (! empty($payload)) {
            $card->update($payload);
        }
        $card->refresh();

        $this->logCardChanges($card, $actor, $before);

        return $card;
    }

    public function updateDates(Card $card, User $actor, array $data): Card
    {
        $payload = [];
        foreach (['start_at', 'due_at'] as $field) {
            if (array_key_exists($field, $data)) {
                $payload[$field] = $data[$field];
            }
        }
        $before = $card->only(['title', 'start_at', 'due_at', 'is_done', 'is_archived', 'board_list_id']);
        if (! empty($payload)) {
            $card->update($payload);
        }
        $card->refresh();
        $this->logCardChanges($card, $actor, $before);
        return $card;
    }

    private function logCardChanges(Card $card, User $actor, array $before): void
    {
        $board = $card->boardList->board;
        if (array_key_exists('is_done', $before) && (bool) $before['is_done'] !== (bool) $card->is_done) {
            $this->activity->log($board, $actor, $card->is_done ? 'card.completed' : 'card.reopened', $card, ['title' => $card->title]);
        }
        $beforeDue = $this->fmtDateTime($before['due_at'] ?? null);
        $afterDue = $card->due_at?->format('Y-m-d H:i:s');
        $beforeStart = $this->fmtDateTime($before['start_at'] ?? null);
        $afterStart = $card->start_at?->format('Y-m-d H:i:s');
        if ((array_key_exists('due_at', $before) && $beforeDue !== $afterDue) || (array_key_exists('start_at', $before) && $beforeStart !== $afterStart)) {
            $this->activity->log($board, $actor, 'card.dates_changed', $card, [
                'title' => $card->title,
                'start_at' => $afterStart,
                'due_at' => $afterDue,
            ]);
        }
        if (array_key_exists('is_archived', $before) && (bool) $before['is_archived'] !== (bool) $card->is_archived) {
            $this->activity->log($board, $actor, $card->is_archived ? 'card.archived' : 'card.restored', $card, ['title' => $card->title]);
        }
    }

    private function fmtDateTime(mixed $value): ?string
    {
        if (! $value) return null;
        if ($value instanceof \DateTimeInterface) return $value->format('Y-m-d H:i:s');
        return (string) $value;
    }

    /**
     * Move a card to a (possibly different) list at a target position.
     */
    public function move(Card $card, BoardList $targetList, int $targetPosition, ?User $actor = null): Card
    {
        $sourceList = $card->boardList;

        if ($sourceList->board_id !== $targetList->board_id) {
            throw ValidationException::withMessages(['board_list_id' => __('projects.cannot_move_card_cross_board')]);
        }

        $fromListName = $sourceList->name;
        $doneChanged = false;

        DB::transaction(function () use ($card, $sourceList, $targetList, $targetPosition, &$doneChanged): void {
            $listIds = array_values(array_unique([$sourceList->id, $targetList->id]));
            BoardList::query()->whereIn('id', $listIds)->lockForUpdate()->get();

            if ($sourceList->id === $targetList->id) {
                $cards = $targetList->cards()->orderBy('position')->lockForUpdate()->get();
                $ordered = $cards->reject(fn ($c) => $c->id === $card->id)->values();
                $targetPosition = max(0, min($targetPosition, $ordered->count()));
                $ordered->splice($targetPosition, 0, [$card]);
                foreach ($ordered as $index => $item) {
                    $updates = [];
                    if ($item->position !== $index) {
                        $updates['position'] = $index;
                    }
                    if (! empty($updates)) {
                        $item->update($updates);
                    }
                }
            } else {
                $sourceCards = $sourceList->cards()->where('id', '!=', $card->id)->orderBy('position')->lockForUpdate()->get();
                foreach ($sourceCards->values() as $index => $item) {
                    if ($item->position !== $index) {
                        $item->update(['position' => $index]);
                    }
                }

                $targetCards = $targetList->cards()->orderBy('position')->lockForUpdate()->get();
                $ordered = $targetCards->values();
                $targetPosition = max(0, min($targetPosition, $ordered->count()));
                $ordered->splice($targetPosition, 0, [$card]);
                foreach ($ordered as $index => $item) {
                    $updates = ['position' => $index];
                    if ($item->id === $card->id) {
                        $updates['board_list_id'] = $targetList->id;
                        $shouldBeDone = (bool) $targetList->is_done_list;
                        if ((bool) $card->is_done !== $shouldBeDone) {
                            $updates['is_done'] = $shouldBeDone;
                            $updates['completed_at'] = $shouldBeDone ? now() : null;
                            $doneChanged = true;
                        }
                    }
                    $item->update($updates);
                }
            }
        });

        $card->refresh();
        if ($actor && $sourceList->id !== $targetList->id) {
            $this->activity->log($targetList->board, $actor, 'card.moved', $card, [
                'title' => $card->title,
                'from' => $fromListName,
                'to' => $targetList->name,
            ]);
            if ($doneChanged) {
                $this->activity->log($targetList->board, $actor, $card->is_done ? 'card.completed' : 'card.reopened', $card, [
                    'title' => $card->title,
                    'reason' => 'list_move',
                ]);
            }
        }

        return $card;
    }

    public function syncMembers(Card $card, array $userIds, ?User $actor = null): void
    {
        $board = $card->boardList->board;
        $memberIds = $board->members()->pluck('users.id')->push($board->owner_id)->unique()->values();

        $valid = collect($userIds)
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->filter(fn ($id) => $memberIds->contains($id))
            ->values();

        $invalid = collect($userIds)->map(fn ($id) => (int) $id)->diff($valid);
        if ($invalid->isNotEmpty()) {
            throw ValidationException::withMessages(['member_ids' => __('projects.card_member_must_be_board_member')]);
        }

        $before = $card->members()->pluck('users.id')->map(fn ($id) => (int) $id)->sort()->values()->all();
        $card->members()->sync($valid);
        $after = $valid->sort()->values()->all();

        if ($before !== $after) {
            $added = array_values(array_diff($after, $before));
            $removed = array_values(array_diff($before, $after));
            if ($actor) {
                $this->activity->log($board, $actor, 'card.members_changed', $card, ['title' => $card->title, 'added' => $added, 'removed' => $removed]);
            }
            if (! empty($added)) {
                $this->notifyAssigned($card, $added, $actor);
            }
        }
    }

    private function notifyAssigned(Card $card, array $userIds, ?User $actor): void
    {
        $card->loadMissing('boardList.board');
        $recipients = User::query()->whereIn('id', $userIds)->where('is_active', true)->get();
        foreach ($recipients as $recipient) {
            if ($actor && $recipient->id === $actor->id) {
                continue;
            }
            $recipient->notify(new CardAssignedNotification($card, $actor));
        }
    }

    public function syncLabels(Card $card, array $labelIds): void
    {
        $board = $card->boardList->board;
        $boardLabelIds = $board->labels()->pluck('id');

        $valid = collect($labelIds)
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->filter(fn ($id) => $boardLabelIds->contains($id))
            ->values();

        $invalid = collect($labelIds)->map(fn ($id) => (int) $id)->diff($valid);
        if ($invalid->isNotEmpty()) {
            throw ValidationException::withMessages(['label_ids' => __('projects.label_not_in_board')]);
        }

        $card->labels()->sync($valid);
    }

    public function cardPayload(Card $card, ?User $viewer = null): array
    {
        $card->loadMissing(['members:id,name', 'labels:id,board_id,name,color', 'checklists.items', 'comments.user:id,name', 'attachments.user:id,name', 'activities.user:id,name', 'boardList.board']);
        $dueAt = $card->due_at;
        $startAt = $card->start_at;
        $progress = $card->checklistProgress();
        $board = $card->boardList?->board;
        $rangeWarning = $this->rangeWarning($card, $board);

        return [
            'id' => $card->id,
            'board_list_id' => $card->board_list_id,
            'title' => $card->title,
            'description' => $card->description ?? '',
            'position' => $card->position,
            'start_at' => $startAt?->format('Y-m-d\TH:i'),
            'start_at_display' => $startAt?->format('d/m/Y H:i'),
            'due_at' => $dueAt?->format('Y-m-d\TH:i'),
            'due_at_display' => $dueAt?->format('d/m/Y H:i'),
            'duration_days' => $card->durationDays(),
            'range_warning' => $rangeWarning,
            'is_done' => (bool) $card->is_done,
            'completed_at' => $card->completed_at?->format('Y-m-d H:i:s'),
            'is_archived' => (bool) $card->is_archived,
            'is_overdue' => $card->isOverdue(),
            'is_due_soon' => $card->isDueSoon(),
            'members' => $card->members->map(fn ($u) => [
                'id' => $u->id,
                'name' => $u->name,
                'initials' => $this->initials($u->name),
            ])->values(),
            'labels' => $card->labels->map(fn ($l) => [
                'id' => $l->id,
                'name' => $l->name,
                'color' => $l->color,
                'bg' => $l->colorHex(),
                'text' => $l->textHex(),
            ])->values(),
            'checklist_done' => $progress['done'],
            'checklist_total' => $progress['total'],
            'comments_count' => $card->comments->count(),
            'attachments_count' => $card->attachments->count(),
            'checklists' => $card->checklists->map(fn ($cl) => [
                'id' => $cl->id,
                'title' => $cl->title,
                'position' => $cl->position,
                'items' => $cl->items->map(fn ($it) => [
                    'id' => $it->id,
                    'content' => $it->content,
                    'is_done' => (bool) $it->is_done,
                    'position' => $it->position,
                ])->values(),
            ])->values(),
            'comments' => $card->comments->map(fn ($c) => [
                'id' => $c->id,
                'user_id' => $c->user_id,
                'user_name' => $c->user?->name ?? '',
                'body' => $c->body,
                'created_at' => $c->created_at?->format('Y-m-d H:i:s'),
                'created_at_human' => $c->created_at?->locale(app()->getLocale())->diffForHumans(),
                'can_manage' => $viewer ? ($viewer->is_admin || $viewer->id === $c->user_id) : false,
            ])->values(),
            'attachments' => $card->attachments->map(fn ($a) => [
                'id' => $a->id,
                'user_name' => $a->user?->name ?? '',
                'original_name' => $a->original_name,
                'mime' => $a->mime,
                'size' => $a->size,
                'size_human' => $a->humanSize(),
                'is_image' => $a->isImage(),
                'url' => route('projects.attachments.show', $a),
                'download_url' => route('projects.attachments.download', $a),
                'created_at_human' => $a->created_at?->locale(app()->getLocale())->diffForHumans(),
                'can_delete' => $viewer ? ($viewer->is_admin || $viewer->id === $a->user_id) : false,
            ])->values(),
            'activities' => $card->activities()->with('user:id,name')->latest('created_at')->limit(20)->get()->map(fn ($a) => [
                'id' => $a->id,
                'action' => $a->action,
                'meta' => $a->meta ?? [],
                'user_name' => $a->user?->name ?? '',
                'created_at_human' => $a->created_at?->locale(app()->getLocale())->diffForHumans(),
            ])->values(),
        ];
    }

    public function rangeWarning(Card $card, ?Board $board): ?string
    {
        if (! $board || (! $board->start_date && ! $board->end_date)) {
            return null;
        }

        $start = $card->start_at?->copy()->startOfDay();
        $end = $card->due_at?->copy()->startOfDay();
        if (! $start && ! $end) {
            return null;
        }

        $boardStart = $board->start_date?->copy()->startOfDay();
        $boardEnd = $board->end_date?->copy()->startOfDay();

        if ($start && $boardStart && $start->lt($boardStart)) {
            return __('projects.card_outside_project_range');
        }
        if ($start && $boardEnd && $start->gt($boardEnd)) {
            return __('projects.card_outside_project_range');
        }
        if ($end && $boardStart && $end->lt($boardStart)) {
            return __('projects.card_outside_project_range');
        }
        if ($end && $boardEnd && $end->gt($boardEnd)) {
            return __('projects.card_outside_project_range');
        }

        return null;
    }

    public function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        return collect($parts)->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    }
}
