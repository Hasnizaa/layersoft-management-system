<?php

namespace App\Services\Calendar;

use App\Contracts\CalendarEventProvider;
use App\Models\Card;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class ProjectDueDateProvider implements CalendarEventProvider
{
    public function events(CarbonInterface $start, CarbonInterface $end, User $user): Collection
    {
        $query = Card::query()
            ->with(['boardList.board'])
            ->where('is_archived', false)
            ->whereNotNull('due_at')
            ->whereBetween('due_at', [$start, $end]);

        if (! $user->is_admin) {
            $query->whereHas('members', fn ($q) => $q->where('users.id', $user->id));
        }

        return $query->get()->filter(fn (Card $card) => $card->boardList && $card->boardList->board && ! $card->boardList->board->is_archived)
            ->map(function (Card $card): array {
                $board = $card->boardList->board;
                $due = $card->due_at;
                $allDay = false;
                return [
                    'id' => 'project-card-'.$card->id,
                    'title' => $card->title.' ('.$board->name.')',
                    'start' => $due->format('Y-m-d\TH:i:s'),
                    'allDay' => $allDay,
                    'color' => (string) config('calendar.colors.deadline', '#ef4444'),
                    'url' => route('projects.boards.show', $board).'?card='.$card->id,
                    'extendedProps' => [
                        'source' => 'project',
                        'type' => 'deadline',
                        'description' => $card->description,
                        'location' => $board->name,
                        'can_manage' => false,
                        'board_id' => $board->id,
                        'card_id' => $card->id,
                    ],
                ];
            })->values();
    }
}
