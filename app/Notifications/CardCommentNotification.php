<?php

namespace App\Notifications;

use App\Models\Card;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CardCommentNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly Card $card, public readonly User $actor, public readonly string $excerpt) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $locale = $notifiable->locale ?? app()->getLocale();
        $board = $this->card->boardList->board;
        $url = route('projects.boards.show', $board).'?card='.$this->card->id;
        return (new MailMessage)
            ->subject(__('projects.notify_comment_subject', ['title' => $this->card->title], $locale))
            ->greeting(__('notifications.greeting', ['name' => $notifiable->name], $locale))
            ->line(__('projects.notify_comment_body', ['actor' => $this->actor->name, 'title' => $this->card->title], $locale))
            ->line('"'.$this->excerpt.'"')
            ->action(__('projects.open_card', [], $locale), $url)
            ->line(__('notifications.thank_you', [], $locale));
    }

    public function toArray(object $notifiable): array
    {
        $board = $this->card->boardList->board;
        return [
            'type' => 'card_comment',
            'card_id' => $this->card->id,
            'card_title' => $this->card->title,
            'board_id' => $board->id,
            'board_name' => $board->name,
            'actor_id' => $this->actor->id,
            'actor_name' => $this->actor->name,
            'excerpt' => $this->excerpt,
            'url' => route('projects.boards.show', $board).'?card='.$this->card->id,
            'message' => __('projects.notify_comment_body', ['actor' => $this->actor->name, 'title' => $this->card->title], $notifiable->locale ?? app()->getLocale()),
        ];
    }
}
