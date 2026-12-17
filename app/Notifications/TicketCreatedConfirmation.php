<?php

namespace App\Notifications;

use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketCreatedConfirmation extends Notification
{
    use Queueable;

    public function __construct(public readonly Ticket $ticket) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $locale = $this->ticket->locale ?: 'ms';
        $url = route('helpdesk.track.show', $this->ticket->token);

        return (new MailMessage)
            ->subject(__('helpdesk.mail_created_subject', ['number' => $this->ticket->number], $locale))
            ->greeting(__('helpdesk.mail_greeting', ['name' => $this->ticket->requester_name], $locale))
            ->line(__('helpdesk.mail_created_line', ['number' => $this->ticket->number], $locale))
            ->line(__('helpdesk.mail_subject_label', ['subject' => $this->ticket->subject], $locale))
            ->action(__('helpdesk.track_ticket', [], $locale), $url)
            ->line(__('helpdesk.mail_tracking_hint', [], $locale));
    }
}
