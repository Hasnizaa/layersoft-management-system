<?php

namespace App\Notifications;

use App\Models\Board;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BoardMemberAddedNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly Board $board, public readonly ?User $actor = null) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $locale = $notifiable->locale ?? app()->getLocale();
        $url = route('projects.boards.show', $this->board);
        return (new MailMessage)
            ->subject(__('projects.notify_board_added_subject', ['board' => $this->board->name], $locale))
            ->greeting(__('notifications.greeting', ['name' => $notifiable->name], $locale))
            ->line(__('projects.notify_board_added_body', ['board' => $this->board->name], $locale))
            ->action(__('projects.open_board', [], $locale), $url)
            ->line(__('notifications.thank_you', [], $locale));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'board_member_added',
            'board_id' => $this->board->id,
            'board_name' => $this->board->name,
            'actor_id' => $this->actor?->id,
            'actor_name' => $this->actor?->name,
            'url' => route('projects.boards.show', $this->board),
            'message' => __('projects.notify_board_added_body', ['board' => $this->board->name], $notifiable->locale ?? app()->getLocale()),
        ];
    }
}
