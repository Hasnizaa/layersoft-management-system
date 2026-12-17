<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Notifications\TicketStatusUpdatedNotification;
use App\Services\HelpdeskService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class CloseResolvedTickets extends Command
{
    protected $signature = 'tickets:auto-close';

    protected $description = 'Auto-close resolved tickets after the configured number of days.';

    public function handle(HelpdeskService $helpdesk): int
    {
        $days = (int) config('helpdesk.auto_close_resolved_days', 7);
        $cutoff = now()->subDays($days);

        Ticket::query()
            ->where('status', Ticket::STATUS_RESOLVED)
            ->where(function ($q) use ($cutoff) {
                $q->where('resolved_at', '<=', $cutoff)
                    ->orWhere(function ($q2) use ($cutoff) {
                        $q2->whereNull('resolved_at')->where('updated_at', '<=', $cutoff);
                    });
            })
            ->chunkById(100, function ($tickets) use ($helpdesk) {
                foreach ($tickets as $ticket) {
                    $ticket->update([
                        'status' => Ticket::STATUS_CLOSED,
                        'closed_at' => now(),
                        'last_activity_at' => now(),
                    ]);
                    $helpdesk->logActivity($ticket, 'auto_closed', null, ['days' => (int) config('helpdesk.auto_close_resolved_days', 7)]);

                    try {
                        Notification::route('mail', $ticket->requester_email)
                            ->notify(new TicketStatusUpdatedNotification($ticket->fresh(), 'auto_closed'));
                    } catch (\Throwable $e) {
                        Log::warning('helpdesk.auto_close_notify_failed', ['ticket_id' => $ticket->id, 'error' => $e->getMessage()]);
                    }
                }
            });

        $this->info('Done.');
        return self::SUCCESS;
    }
}
