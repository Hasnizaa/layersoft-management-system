<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Models\TicketActivity;
use App\Models\User;
use App\Notifications\TicketSlaReminderNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class RemindSlaTickets extends Command
{
    protected $signature = 'tickets:remind-sla';

    protected $description = 'Send SLA reminders for tickets with no first response.';

    public function handle(): int
    {
        $hours = (int) config('helpdesk.first_response_target_hours', 24);
        $cutoff = now()->subHours($hours);

        Ticket::query()
            ->with(['assignee'])
            ->whereNull('first_response_at')
            ->whereIn('status', [Ticket::STATUS_OPEN, Ticket::STATUS_IN_PROGRESS, Ticket::STATUS_WAITING_CLIENT])
            ->where('created_at', '<=', $cutoff)
            ->chunkById(100, function ($tickets) {
                foreach ($tickets as $ticket) {
                    $already = TicketActivity::query()
                        ->where('ticket_id', $ticket->id)
                        ->where('action', 'sla_reminded')
                        ->exists();
                    if ($already) {
                        continue;
                    }

                    $recipients = collect();
                    if ($ticket->assignee && $ticket->assignee->is_active) {
                        $recipients->push($ticket->assignee);
                    } else {
                        $recipients = User::query()->where('is_admin', true)->where('is_active', true)->get();
                    }

                    if ($recipients->isNotEmpty()) {
                        Notification::send($recipients, new TicketSlaReminderNotification($ticket));
                    }

                    TicketActivity::create([
                        'ticket_id' => $ticket->id,
                        'user_id' => null,
                        'action' => 'sla_reminded',
                        'meta' => ['hours' => (int) config('helpdesk.first_response_target_hours', 24)],
                        'created_at' => now(),
                    ]);
                }
            });

        $this->info('Done.');
        return self::SUCCESS;
    }
}
