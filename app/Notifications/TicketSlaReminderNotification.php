<?php

namespace App\Notifications;

use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketSlaReminderNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly Ticket $ticket) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $locale = $notifiable->locale ?? app()->getLocale();
        return (new MailMessage)
            ->subject(__('helpdesk.mail_sla_subject', ['number' => $this->ticket->number], $locale))
            ->greeting(__('notifications.greeting', ['name' => $notifiable->name], $locale))
            ->line(__('helpdesk.mail_sla_line', ['number' => $this->ticket->number, 'subject' => $this->ticket->subject], $locale))
            ->action(__('helpdesk.view_ticket', [], $locale), route('helpdesk.tickets.show', $this->ticket));
    }

    public function toArray(object $notifiable): array
    {
        $locale = $notifiable->locale ?? app()->getLocale();
        return [
            'type' => 'ticket_sla',
            'ticket_id' => $this->ticket->id,
            'ticket_number' => $this->ticket->number,
            'url' => route('helpdesk.tickets.show', $this->ticket),
            'message' => __('helpdesk.notify_sla', ['number' => $this->ticket->number], $locale),
        ];
    }
}
