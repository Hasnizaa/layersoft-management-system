<?php

namespace App\Notifications;

use App\Models\Ticket;
use App\Models\TicketReply;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketRepliedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Ticket $ticket,
        public readonly TicketReply $reply,
        public readonly string $audience = 'staff' // staff|client
    ) {}

    public function via(object $notifiable): array
    {
        if ($notifiable instanceof \Illuminate\Notifications\AnonymousNotifiable) {
            return ['mail'];
        }
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        if ($this->audience === 'client' || $notifiable instanceof AnonymousNotifiable) {
            $locale = $this->ticket->locale ?: 'ms';
            $url = route('helpdesk.track.show', $this->ticket->token);
            return (new MailMessage)
                ->subject(__('helpdesk.mail_reply_subject', ['number' => $this->ticket->number], $locale))
                ->greeting(__('helpdesk.mail_greeting', ['name' => $this->ticket->requester_name], $locale))
                ->line(__('helpdesk.mail_reply_line', ['number' => $this->ticket->number], $locale))
                ->line(__('helpdesk.mail_reply_excerpt', [], $locale))
                ->line($this->excerpt($this->reply->body))
                ->action(__('helpdesk.track_ticket', [], $locale), $url);
        }

        $locale = $notifiable->locale ?? app()->getLocale();
        return (new MailMessage)
            ->subject(__('helpdesk.mail_client_replied_subject', ['number' => $this->ticket->number], $locale))
            ->greeting(__('notifications.greeting', ['name' => $notifiable->name], $locale))
            ->line(__('helpdesk.mail_client_replied_line', ['number' => $this->ticket->number, 'name' => $this->ticket->requester_name], $locale))
            ->action(__('helpdesk.view_ticket', [], $locale), route('helpdesk.tickets.show', $this->ticket));
    }

    public function toArray(object $notifiable): array
    {
        $locale = $notifiable->locale ?? app()->getLocale();
        if ($this->audience === 'client') {
            return [
                'type' => 'ticket_replied',
                'ticket_id' => $this->ticket->id,
                'ticket_number' => $this->ticket->number,
                'url' => route('helpdesk.track.show', $this->ticket->token),
                'message' => __('helpdesk.notify_reply', ['number' => $this->ticket->number], $locale),
            ];
        }

        return [
            'type' => 'ticket_client_replied',
            'ticket_id' => $this->ticket->id,
            'ticket_number' => $this->ticket->number,
            'url' => route('helpdesk.tickets.show', $this->ticket),
            'message' => __('helpdesk.notify_client_replied', ['number' => $this->ticket->number, 'name' => $this->ticket->requester_name], $locale),
        ];
    }

    private function excerpt(string $value, int $limit = 300): string
    {
        $value = trim(preg_replace('/\s+/', ' ', $value) ?? $value);
        return mb_strlen($value) > $limit ? mb_substr($value, 0, $limit).'...' : $value;
    }
}
