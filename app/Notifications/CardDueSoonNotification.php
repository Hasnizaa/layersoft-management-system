<?php

namespace App\Notifications;

use App\Models\Card;

class CardDueSoonNotification extends AppNotification
{
    public function __construct(public readonly Card $card, public readonly string $phase = 'due_soon') {}

    public function eventKey(): string
    {
        return 'project.due_soon';
    }

    protected function title(object $notifiable): string
    {
        return __('projects.notify_due_soon_subject', ['title' => $this->card->title]);
    }

    protected function body(object $notifiable): string
    {
        return __('projects.notify_due_soon_body', [
            'title' => $this->card->title,
            'board' => $this->board()->name,
            'due' => $this->card->due_at?->format('d/m/Y H:i'),
        ]);
    }

    protected function url(object $notifiable): string
    {
        return route('projects.boards.show', $this->board()).'?card='.$this->card->id;
    }

    protected function extraData(object $notifiable): array
    {
        return [
            'type' => 'card_due_soon',
            'phase' => $this->phase,
            'card_id' => $this->card->id,
            'card_title' => $this->card->title,
            'board_id' => $this->board()->id,
            'board_name' => $this->board()->name,
            'due_at' => $this->card->due_at?->format('Y-m-d H:i:s'),
        ];
    }

    protected function mailSubject(object $notifiable): string
    {
        return __('projects.notify_due_soon_subject', ['title' => $this->card->title]);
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
