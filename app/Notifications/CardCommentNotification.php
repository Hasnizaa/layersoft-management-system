<?php

namespace App\Notifications;

use App\Models\Card;
use App\Models\User;

class CardCommentNotification extends AppNotification
{
    public function __construct(public readonly Card $card, public readonly User $actor, public readonly string $excerpt) {}

    public function eventKey(): string
    {
        return 'project.comment';
    }

    protected function title(object $notifiable): string
    {
        return __('projects.notify_comment_subject', ['title' => $this->card->title]);
    }

    protected function body(object $notifiable): string
    {
        return __('projects.notify_comment_body', [
            'actor' => $this->actor->name,
            'title' => $this->card->title,
        ]);
    }

    protected function url(object $notifiable): string
    {
        return route('projects.boards.show', $this->board()).'?card='.$this->card->id;
    }

    protected function extraData(object $notifiable): array
    {
        return [
            'type' => 'card_comment',
            'card_id' => $this->card->id,
            'card_title' => $this->card->title,
            'board_id' => $this->board()->id,
            'board_name' => $this->board()->name,
            'actor_id' => $this->actor->id,
            'actor_name' => $this->actor->name,
            'excerpt' => $this->excerpt,
        ];
    }

    protected function mailSubject(object $notifiable): string
    {
        return __('projects.notify_comment_subject', ['title' => $this->card->title]);
    }

    protected function mailLines(object $notifiable): array
    {
        return [
            $this->body($notifiable),
            '"'.$this->excerpt.'"',
        ];
    }

    protected function mailAction(object $notifiable): ?array
    {
        return ['label' => __('projects.open_card'), 'url' => $this->url($notifiable)];
    }

    private function board(): \App\Models\Board
    {
        return $this->card->boardList->board;
    }
}
