<?php

namespace App\Notifications;

use App\Models\Ticket;

class TicketSlaReminderNotification extends AppNotification
{
    public function __construct(public readonly Ticket $ticket) {}

    public function eventKey(): string
    {
        return 'ticket.sla_breach';
    }

    protected function title(object $notifiable): string
    {
        return __('helpdesk.mail_sla_subject', ['number' => $this->ticket->number]);
    }

    protected function body(object $notifiable): string
    {
        return __('helpdesk.notify_sla', ['number' => $this->ticket->number]);
    }

    protected function url(object $notifiable): string
    {
        return route('helpdesk.tickets.show', $this->ticket);
    }

    protected function extraData(object $notifiable): array
    {
        return [
            'type' => 'ticket_sla',
            'ticket_id' => $this->ticket->id,
            'ticket_number' => $this->ticket->number,
        ];
    }

    protected function mailSubject(object $notifiable): string
    {
        return __('helpdesk.mail_sla_subject', ['number' => $this->ticket->number]);
    }

    protected function mailLines(object $notifiable): array
    {
        return [
            __('helpdesk.mail_sla_line', [
                'number' => $this->ticket->number,
                'subject' => $this->ticket->subject,
            ]),
        ];
    }

    protected function mailAction(object $notifiable): ?array
    {
        return ['label' => __('helpdesk.view_ticket'), 'url' => $this->url($notifiable)];
    }
}
