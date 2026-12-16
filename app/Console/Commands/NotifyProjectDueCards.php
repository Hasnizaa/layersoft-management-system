<?php

namespace App\Console\Commands;

use App\Models\Card;
use App\Notifications\CardDueSoonNotification;
use App\Notifications\CardOverdueNotification;
use Illuminate\Console\Command;

class NotifyProjectDueCards extends Command
{
    protected $signature = 'projects:notify-due';
    protected $description = 'Notify card members about due-soon (24h) and overdue project cards (once per phase).';

    public function handle(): int
    {
        $now = now();
        $soonCutoff = $now->copy()->addDay();

        $cards = Card::query()
            ->with(['members', 'boardList.board'])
            ->where('is_done', false)
            ->where('is_archived', false)
            ->whereNotNull('due_at')
            ->where('due_at', '<=', $soonCutoff)
            ->whereHas('boardList.board', fn ($q) => $q->where('is_archived', false))
            ->get();

        $sent = 0;
        foreach ($cards as $card) {
            $phase = $card->due_at->isPast() ? 'overdue' : 'due_soon';
            foreach ($card->members as $member) {
                if (! $member->is_active) {
                    continue;
                }
                $already = $member->notifications()
                    ->where('type', $phase === 'overdue' ? CardOverdueNotification::class : CardDueSoonNotification::class)
                    ->where('data->card_id', $card->id)
                    ->where('data->phase', $phase)
                    ->exists();
                if ($already) {
                    continue;
                }

                $notification = $phase === 'overdue' ? new CardOverdueNotification($card) : new CardDueSoonNotification($card);
                $member->notify($notification);
                $latest = $member->notifications()
                    ->where('type', get_class($notification))
                    ->where('data->card_id', $card->id)
                    ->latest()
                    ->first();
                if ($latest) {
                    $data = $latest->data;
                    $data['phase'] = $phase;
                    $latest->data = $data;
                    $latest->save();
                }
                $sent++;
            }
        }

        $this->info("Project due notifications processed. Sent: {$sent}.");
        return self::SUCCESS;
    }
}
