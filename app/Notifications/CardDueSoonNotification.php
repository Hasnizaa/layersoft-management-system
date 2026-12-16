<?php

namespace App\Notifications;

use App\Models\Card;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CardDueSoonNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly Card $card, public readonly string $phase = 'due_soon') {}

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
            ->subject(__('projects.notify_due_soon_subject', ['title' => $this->card->title], $locale))
            ->greeting(__('notifications.greeting', ['name' => $notifiable->name], $locale))
            ->line(__('projects.notify_due_soon_body', ['title' => $this->card->title, 'board' => $board->name, 'due' => $this->card->due_at?->format('d/m/Y H:i')], $locale))
            ->action(__('projects.open_card', [], $locale), $url)
            ->line(__('notifications.thank_you', [], $locale));
    }

    public function toArray(object $notifiable): array
    {
        $board = $this->card->boardList->board;
        return [
            'type' => 'card_due_soon',
            'phase' => $this->phase,
            'card_id' => $this->card->id,
            'card_title' => $this->card->title,
            'board_id' => $board->id,
            'board_name' => $board->name,
            'due_at' => $this->card->due_at?->format('Y-m-d H:i:s'),
            'url' => route('projects.boards.show', $board).'?card='.$this->card->id,
            'message' => __('projects.notify_due_soon_body', ['title' => $this->card->title, 'board' => $board->name, 'due' => $this->card->due_at?->format('d/m/Y H:i')], $notifiable->locale ?? app()->getLocale()),
        ];
    }
}
