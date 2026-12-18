<?php

namespace App\Notifications;

use App\Models\Ticket;
use Illuminate\Notifications\AnonymousNotifiable;

class TicketStatusUpdatedNotification extends AppNotification
{
    public function __construct(public readonly Ticket $ticket, public readonly string $event) {}

    public function eventKey(): string
    {
        // Client-facing status mail bypasses preferences; internal staff
        // updates follow the client-reply preference.
        return $this->event === 'closed_by_client' ? 'ticket.client_reply' : 'ticket.client_status';
    }

    protected function isClient(object $notifiable): bool
    {
        return $notifiable instanceof AnonymousNotifiable;
    }

    protected function title(object $notifiable): string
    {
        if ($this->isClient($notifiable)) {
            return match ($this->event) {
                'resolved' => __('helpdesk.mail_resolved_subject', ['number' => $this->ticket->number]),
                'auto_closed' => __('helpdesk.mail_auto_closed_subject', ['number' => $this->ticket->number]),
                default => __('helpdesk.mail_closed_subject', ['number' => $this->ticket->number]),
            };
        }

        return __('helpdesk.notify_status', [
            'number' => $this->ticket->number,
            'status' => $this->statusLabel(),
        ]);
    }

    protected function body(object $notifiable): string
    {
        return __('helpdesk.notify_status', [
            'number' => $this->ticket->number,
            'status' => $this->statusLabel(),
        ]);
    }

    private function statusLabel(): string
    {
        return match ($this->event) {
            'closed_by_client' => __('helpdesk.status.closed_by_client'),
            'auto_closed' => __('helpdesk.status.auto_closed'),
            default => __(config('helpdesk.statuses.'.$this->event.'.label', 'helpdesk.status.'.$this->event)),
        };
    }

    protected function url(object $notifiable): string
    {
        return $this->isClient($notifiable)
            ? route('helpdesk.track.show', $this->ticket->token)
            : route('helpdesk.tickets.show', $this->ticket);
    }

    protected function extraData(object $notifiable): array
    {
        return [
            'type' => 'ticket_status',
            'ticket_id' => $this->ticket->id,
            'ticket_number' => $this->ticket->number,
            'event' => $this->event,
        ];
    }

    protected function localeFor(object $notifiable): string
    {
        if ($this->isClient($notifiable)) {
            return in_array($this->ticket->locale, ['ms', 'en'], true) ? $this->ticket->locale : 'ms';
        }

        return parent::localeFor($notifiable);
    }

    protected function recipientName(object $notifiable): string
    {
        return $this->isClient($notifiable)
            ? (string) $this->ticket->requester_name
            : parent::recipientName($notifiable);
    }

    protected function mailSubject(object $notifiable): string
    {
        if ($this->isClient($notifiable)) {
            return match ($this->event) {
                'resolved' => __('helpdesk.mail_resolved_subject', ['number' => $this->ticket->number]),
                'auto_closed' => __('helpdesk.mail_auto_closed_subject', ['number' => $this->ticket->number]),
                default => __('helpdesk.mail_closed_subject', ['number' => $this->ticket->number]),
            };
        }

        return $this->event === 'auto_closed'
            ? __('helpdesk.mail_auto_closed_subject', ['number' => $this->ticket->number])
            : __('helpdesk.mail_closed_subject', ['number' => $this->ticket->number]);
    }

    protected function mailLines(object $notifiable): array
    {
        if ($this->isClient($notifiable)) {
            if ($this->event === 'resolved') {
                return [
                    __('helpdesk.mail_resolved_line', ['number' => $this->ticket->number]),
                    __('helpdesk.mail_resolved_hint'),
                ];
            }

            return [
                $this->event === 'auto_closed'
                    ? __('helpdesk.mail_auto_closed_line', ['number' => $this->ticket->number])
                    : __('helpdesk.mail_closed_line', ['number' => $this->ticket->number]),
            ];
        }

        return [
            $this->event === 'auto_closed'
                ? __('helpdesk.mail_auto_closed_line', ['number' => $this->ticket->number])
                : __('helpdesk.mail_closed_line', ['number' => $this->ticket->number]),
        ];
    }

    protected function mailAction(object $notifiable): ?array
    {
        return [
            'label' => $this->isClient($notifiable) ? __('helpdesk.track_ticket') : __('helpdesk.view_ticket'),
            'url' => $this->url($notifiable),
        ];
    }
}
