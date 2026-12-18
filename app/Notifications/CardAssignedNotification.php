<?php

namespace App\Notifications;

use App\Models\Card;
use App\Models\User;

class CardAssignedNotification extends AppNotification
{
    public function __construct(public readonly Card $card, public readonly ?User $actor = null) {}

    public function eventKey(): string
    {
        return 'project.card_assigned';
    }

    protected function title(object $notifiable): string
    {
        return __('projects.notify_assigned_subject', ['title' => $this->card->title]);
    }

    protected function body(object $notifiable): string
    {
        return __('projects.notify_assigned_body', [
            'title' => $this->card->title,
            'board' => $this->board()->name,
        ]);
    }

    protected function url(object $notifiable): string
    {
        return route('projects.boards.show', $this->board()).'?card='.$this->card->id;
    }

    protected function extraData(object $notifiable): array
    {
        return [
            'type' => 'card_assigned',
            'card_id' => $this->card->id,
            'card_title' => $this->card->title,
            'board_id' => $this->board()->id,
            'board_name' => $this->board()->name,
            'actor_id' => $this->actor?->id,
            'actor_name' => $this->actor?->name,
        ];
    }

    protected function mailSubject(object $notifiable): string
    {
        return __('projects.notify_assigned_subject', ['title' => $this->card->title]);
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
