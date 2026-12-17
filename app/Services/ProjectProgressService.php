<?php

namespace App\Services;

use App\Models\Board;
use Carbon\Carbon;

class ProjectProgressService
{
    /**
     * @return array{
     *   progress_percent:int,
     *   done_cards:int,
     *   total_cards:int,
     *   overdue_cards:int,
     *   elapsed_percent:int|null,
     *   health:string,
     *   health_hex:string,
     *   days_label:string|null,
     *   days_value:int|null,
     *   days_state:string|null
     * }
     */
    public function forBoard(Board $board): array
    {
        $lists = $board->relationLoaded('lists') ? $board->lists : $board->lists()->get();
        $cards = $lists->flatMap(fn ($list) => $list->relationLoaded('cards') ? $list->cards : $list->cards()->get());
        $activeCards = $cards->where('is_archived', false);
        $total = $activeCards->count();
        $done = $activeCards->where('is_done', true)->count();
        $overdue = $activeCards->filter(fn ($card) => ! $card->is_done && $card->due_at && $card->due_at->isPast())->count();

        $progressPercent = $total > 0 ? (int) round(($done / $total) * 100) : 0;
        $progressPercent = max(0, min(100, $progressPercent));

        $elapsedPercent = null;
        $daysLabel = null;
        $daysValue = null;
        $daysState = null;
        $start = $board->start_date;
        $end = $board->end_date;

        if ($start && $end) {
            $totalDays = $start->diffInDays($end);
            if ($totalDays <= 0) {
                $elapsedPercent = now()->startOfDay()->lte($end) ? 0 : 100;
            } else {
                $passed = $start->diffInDays(now()->startOfDay(), false);
                $elapsedPercent = (int) round(($passed / $totalDays) * 100);
                $elapsedPercent = max(0, min(100, $elapsedPercent));
            }

            $today = Carbon::today();
            if ($today->lte($end)) {
                $daysValue = $today->diffInDays($end);
                $daysState = 'remaining';
            } else {
                $daysValue = $end->diffInDays($today);
                $daysState = 'late';
            }
        } elseif ($end) {
            $today = Carbon::today();
            $daysValue = abs($today->diffInDays($end, false));
            $daysState = $today->lte($end) ? 'remaining' : 'late';
        }

        if ($daysValue !== null && $daysState !== null) {
            $key = $daysState === 'late' ? 'projects.days_late' : 'projects.days_left';
            $daysLabel = __($key, ['count' => $daysValue]);
        }

        $health = $this->health($board, $progressPercent, $elapsedPercent);
        $healthHex = config('projects.health.'.$health.'.hex', '#6b7280');

        return [
            'progress_percent' => $progressPercent,
            'done_cards' => $done,
            'total_cards' => $total,
            'overdue_cards' => $overdue,
            'elapsed_percent' => $elapsedPercent,
            'health' => $health,
            'health_hex' => $healthHex,
            'days_value' => $daysValue,
            'days_state' => $daysState,
            'days_label' => $daysLabel,
        ];
    }

    public function health(Board $board, int $progressPercent, ?int $elapsedPercent): string
    {
        $end = $board->end_date;
        $today = Carbon::today();

        if ($board->status === 'completed' || $progressPercent >= 100) {
            return 'completed';
        }

        if ($end && $today->gt($end) && $progressPercent < 100) {
            return 'overdue';
        }

        if ($elapsedPercent === null) {
            return 'no_timeline';
        }

        $gap = (int) config('projects.at_risk_gap', 20);
        if ($progressPercent < ($elapsedPercent - $gap)) {
            return 'at_risk';
        }

        return 'on_track';
    }

    /**
     * Lightweight summary for board index cards (no full card hydration required).
     */
    public function summaryForBoards(iterable $boards): array
    {
        $summaries = [];
        foreach ($boards as $board) {
            $summaries[$board->id] = $this->forBoard($board);
        }
        return $summaries;
    }
}
