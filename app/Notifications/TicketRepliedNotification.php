<?php

namespace App\Notifications;

use App\Models\Ticket;
use App\Models\TicketReply;
use Illuminate\Notifications\AnonymousNotifiable;

class TicketRepliedNotification extends AppNotification
{
    public function __construct(
        public readonly Ticket $ticket,
        public readonly TicketReply $reply,
        public readonly string $audience = 'staff' // staff|client
    ) {}

    public function eventKey(): string
    {
        return 'ticket.client_reply';
    }

    protected function isClient(object $notifiable): bool
    {
        return $this->audience === 'client' || $notifiable instanceof AnonymousNotifiable;
    }

    protected function title(object $notifiable): string
    {
        return $this->isClient($notifiable)
            ? __('helpdesk.mail_reply_subject', ['number' => $this->ticket->number])
            : __('helpdesk.mail_client_replied_subject', ['number' => $this->ticket->number]);
    }

    protected function body(object $notifiable): string
    {
        return $this->isClient($notifiable)
            ? __('helpdesk.notify_reply', ['number' => $this->ticket->number])
            : __('helpdesk.notify_client_replied', [
                'number' => $this->ticket->number,
                'name' => $this->ticket->requester_name,
            ]);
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
            'type' => $this->isClient($notifiable) ? 'ticket_replied' : 'ticket_client_replied',
            'ticket_id' => $this->ticket->id,
            'ticket_number' => $this->ticket->number,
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
        return $this->isClient($notifiable)
            ? __('helpdesk.mail_reply_subject', ['number' => $this->ticket->number])
            : __('helpdesk.mail_client_replied_subject', ['number' => $this->ticket->number]);
    }

    protected function mailLines(object $notifiable): array
    {
        if ($this->isClient($notifiable)) {
            return [
                __('helpdesk.mail_reply_line', ['number' => $this->ticket->number]),
                __('helpdesk.mail_reply_excerpt'),
                $this->excerpt($this->reply->body),
            ];
        }

        return [
            __('helpdesk.mail_client_replied_line', [
                'number' => $this->ticket->number,
                'name' => $this->ticket->requester_name,
            ]),
        ];
    }

    protected function mailAction(object $notifiable): ?array
    {
        return [
            'label' => $this->isClient($notifiable) ? __('helpdesk.track_ticket') : __('helpdesk.view_ticket'),
            'url' => $this->url($notifiable),
        ];
    }

    private function excerpt(string $value, int $limit = 300): string
    {
        $value = trim(preg_replace('/\s+/', ' ', $value) ?? $value);

        return mb_strlen($value) > $limit ? mb_substr($value, 0, $limit).'...' : $value;
    }
}
