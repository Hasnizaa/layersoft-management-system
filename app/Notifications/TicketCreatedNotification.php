<?php

namespace App\Notifications;

use App\Models\Ticket;

class TicketCreatedNotification extends AppNotification
{
    public function __construct(public readonly Ticket $ticket) {}

    public function eventKey(): string
    {
        return 'ticket.new';
    }

    protected function title(object $notifiable): string
    {
        return __('helpdesk.mail_new_ticket_subject', ['number' => $this->ticket->number]);
    }

    protected function body(object $notifiable): string
    {
        return __('helpdesk.notify_new_ticket', [
            'number' => $this->ticket->number,
            'name' => $this->ticket->requester_name,
        ]);
    }

    protected function url(object $notifiable): string
    {
        return route('helpdesk.tickets.show', $this->ticket);
    }

    protected function extraData(object $notifiable): array
    {
        return [
            'type' => 'ticket_created',
            'ticket_id' => $this->ticket->id,
            'ticket_number' => $this->ticket->number,
        ];
    }

    protected function mailSubject(object $notifiable): string
    {
        return __('helpdesk.mail_new_ticket_subject', ['number' => $this->ticket->number]);
    }

    protected function mailLines(object $notifiable): array
    {
        return [
            __('helpdesk.mail_new_ticket_line', [
                'number' => $this->ticket->number,
                'name' => $this->ticket->requester_name,
            ]),
            __('helpdesk.mail_subject_label', ['subject' => $this->ticket->subject]),
        ];
    }

    protected function mailAction(object $notifiable): ?array
    {
        return ['label' => __('helpdesk.view_ticket'), 'url' => $this->url($notifiable)];
    }
}
