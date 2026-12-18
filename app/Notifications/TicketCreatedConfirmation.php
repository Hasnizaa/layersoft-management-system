<?php

namespace App\Notifications;

use App\Models\Ticket;

class TicketCreatedConfirmation extends AppNotification
{
    public function __construct(public readonly Ticket $ticket) {}

    public function eventKey(): string
    {
        // Client-only mail; not shown in the preference screens.
        return 'ticket.client_created';
    }

    protected function title(object $notifiable): string
    {
        return __('helpdesk.mail_created_subject', ['number' => $this->ticket->number]);
    }

    protected function body(object $notifiable): string
    {
        return __('helpdesk.mail_created_line', ['number' => $this->ticket->number]);
    }

    protected function url(object $notifiable): string
    {
        return route('helpdesk.track.show', $this->ticket->token);
    }

    protected function localeFor(object $notifiable): string
    {
        return in_array($this->ticket->locale, ['ms', 'en'], true) ? $this->ticket->locale : 'ms';
    }

    protected function recipientName(object $notifiable): string
    {
        return (string) $this->ticket->requester_name;
    }

    protected function mailSubject(object $notifiable): string
    {
        return __('helpdesk.mail_created_subject', ['number' => $this->ticket->number]);
    }

    protected function mailLines(object $notifiable): array
    {
        return [
            __('helpdesk.mail_created_line', ['number' => $this->ticket->number]),
            __('helpdesk.mail_subject_label', ['subject' => $this->ticket->subject]),
            __('helpdesk.mail_tracking_hint'),
        ];
    }

    protected function mailAction(object $notifiable): ?array
    {
        return ['label' => __('helpdesk.track_ticket'), 'url' => $this->url($notifiable)];
    }
}
