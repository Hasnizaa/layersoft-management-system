<?php

namespace App\Notifications;

use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketStatusUpdatedNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly Ticket $ticket, public readonly string $event) {}

    public function via(object $notifiable): array
    {
        if ($notifiable instanceof AnonymousNotifiable) {
            return ['mail'];
        }
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $isRequester = $notifiable instanceof AnonymousNotifiable;
        $locale = $isRequester ? ($this->ticket->locale ?: 'ms') : ($notifiable->locale ?? app()->getLocale());
        $url = $isRequester ? route('helpdesk.track.show', $this->ticket->token) : route('helpdesk.tickets.show', $this->ticket);
        $name = $isRequester ? $this->ticket->requester_name : ($notifiable->name ?? '');

        if ($this->event === 'resolved') {
            return (new MailMessage)
                ->subject(__('helpdesk.mail_resolved_subject', ['number' => $this->ticket->number], $locale))
                ->greeting(__('helpdesk.mail_greeting', ['name' => $name], $locale))
                ->line(__('helpdesk.mail_resolved_line', ['number' => $this->ticket->number], $locale))
                ->action(__('helpdesk.track_ticket', [], $locale), $url)
                ->line(__('helpdesk.mail_resolved_hint', [], $locale));
        }

        $subjectKey = $this->event === 'auto_closed' ? 'helpdesk.mail_auto_closed_subject' : 'helpdesk.mail_closed_subject';
        $lineKey = $this->event === 'auto_closed' ? 'helpdesk.mail_auto_closed_line' : 'helpdesk.mail_closed_line';

        return (new MailMessage)
            ->subject(__($subjectKey, ['number' => $this->ticket->number], $locale))
            ->greeting($isRequester ? __('helpdesk.mail_greeting', ['name' => $name], $locale) : __('notifications.greeting', ['name' => $name], $locale))
            ->line(__($lineKey, ['number' => $this->ticket->number], $locale))
            ->action($isRequester ? __('helpdesk.track_ticket', [], $locale) : __('helpdesk.view_ticket', [], $locale), $url);
    }

    public function toArray(object $notifiable): array
    {
        $locale = $notifiable->locale ?? app()->getLocale();
        return [
            'type' => 'ticket_status',
            'ticket_id' => $this->ticket->id,
            'ticket_number' => $this->ticket->number,
            'event' => $this->event,
            'url' => route('helpdesk.tickets.show', $this->ticket),
            'message' => __('helpdesk.notify_status', ['number' => $this->ticket->number, 'status' => $this->event], $locale),
        ];
    }
}
