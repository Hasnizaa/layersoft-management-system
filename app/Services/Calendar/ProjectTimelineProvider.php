<?php

namespace App\Services\Calendar;

use App\Contracts\CalendarEventProvider;
use App\Models\Board;
use App\Models\BoardMilestone;
use App\Models\Card;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class ProjectTimelineProvider implements CalendarEventProvider
{
    /**
     * Card events are opt-in so the calendar is not noisy by default.
     * The calendar page persists the toggle in localStorage and adds
     * include_project_cards=1 to the events request when enabled.
     */
    public function events(CarbonInterface $start, CarbonInterface $end, User $user): Collection
    {
        $showCards = (bool) request()->boolean('include_project_cards', false);

        $startDate = $start->toDateString();
        $endDate = $end->toDateString();

        $boardQuery = Board::query()
            ->where('is_archived', false)
            ->where(function ($q) use ($startDate, $endDate) {
                $q->where(function ($inner) use ($endDate) {
                    $inner->whereNull('start_date')->orWhereDate('start_date', '<=', $endDate);
                })->where(function ($inner) use ($startDate) {
                    $inner->whereNull('end_date')->orWhereDate('end_date', '>=', $startDate);
                });
            });

        if (! $user->is_admin) {
            $boardQuery->whereHas('members', fn ($m) => $m->where('users.id', $user->id));
        }

        $boards = $boardQuery->get(['id', 'name', 'color', 'start_date', 'end_date']);

        $events = collect();

        foreach ($boards as $board) {
            $s = $board->start_date ?: $board->end_date;
            $e = $board->end_date ?: $board->start_date;
            if (! $s || ! $e) {
                continue;
            }

            $events->push([
                'id' => 'project-board-'.$board->id,
                'title' => __('projects.project_event_title', ['name' => $board->name]),
                'start' => $s->format('Y-m-d'),
                // FullCalendar treats allDay end as exclusive.
                'end' => $e->copy()->addDay()->format('Y-m-d'),
                'allDay' => true,
                'color' => $board->colorHex(),
                'url' => route('projects.boards.show', $board),
                'extendedProps' => [
                    'source' => 'project',
                    'type' => 'project',
                    'description' => null,
                    'location' => null,
                    'can_manage' => false,
                    'board_id' => $board->id,
                ],
            ]);
        }

        $milestoneQuery = BoardMilestone::query()
            ->with('board:id,name,is_archived')
            ->whereBetween('due_date', [$startDate, $endDate])
            ->whereHas('board', function ($q) use ($user) {
                $q->where('is_archived', false);
                if (! $user->is_admin) {
                    $q->whereHas('members', fn ($m) => $m->where('users.id', $user->id));
                }
            });

        foreach ($milestoneQuery->get() as $milestone) {
            $board = $milestone->board;
            if (! $board) {
                continue;
            }

            $events->push([
                'id' => 'project-milestone-'.$milestone->id,
                'title' => __('projects.milestone').': '.$milestone->title,
                'start' => $milestone->due_date->format('Y-m-d'),
                'allDay' => true,
                'color' => (string) config('calendar.colors.milestone', '#7c3aed'),
                'url' => route('projects.boards.show', $board),
                'extendedProps' => [
                    'source' => 'project',
                    'type' => 'milestone',
                    'description' => $milestone->description,
                    'location' => $board->name,
                    'can_manage' => false,
                    'board_id' => $board->id,
                    'milestone_id' => $milestone->id,
                ],
            ]);
        }

        if ($showCards) {
            $cardQuery = Card::query()
                ->with(['boardList.board:id,name,is_archived'])
                ->where('is_archived', false)
                ->whereNotNull('due_at')
                ->whereBetween('due_at', [$start, $end])
                ->whereHas('boardList.board', fn ($q) => $q->where('is_archived', false));

            // Users only see cards assigned to them; admins see every card.
            if (! $user->is_admin) {
                $cardQuery->whereHas('members', fn ($q) => $q->where('users.id', $user->id));
            }

            foreach ($cardQuery->get() as $card) {
                $board = $card->boardList?->board;
                if (! $board || $board->is_archived) {
                    continue;
                }

                $events->push([
                    'id' => 'project-card-'.$card->id,
                    'title' => $card->title.' ('.$board->name.')',
                    'start' => $card->due_at->format('Y-m-d\TH:i:s'),
                    'allDay' => false,
                    'color' => (string) config('calendar.colors.card', '#ef4444'),
                    'url' => route('projects.boards.show', $board).'?card='.$card->id,
                    'extendedProps' => [
                        'source' => 'project',
                        'type' => 'card',
                        'description' => $card->description,
                        'location' => $board->name,
                        'can_manage' => false,
                        'board_id' => $board->id,
                        'card_id' => $card->id,
                    ],
                ]);
            }
        }

        return $events->values();
    }
}
