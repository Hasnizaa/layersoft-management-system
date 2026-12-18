<?php

namespace App\Notifications;

use App\Models\Board;
use App\Models\User;

class BoardMemberAddedNotification extends AppNotification
{
    public function __construct(public readonly Board $board, public readonly ?User $actor = null) {}

    public function eventKey(): string
    {
        return 'project.board_member_added';
    }

    protected function title(object $notifiable): string
    {
        return __('projects.notify_board_added_subject', ['board' => $this->board->name]);
    }

    protected function body(object $notifiable): string
    {
        return __('projects.notify_board_added_body', ['board' => $this->board->name]);
    }

    protected function url(object $notifiable): string
    {
        return route('projects.boards.show', $this->board);
    }

    protected function extraData(object $notifiable): array
    {
        return [
            'type' => 'board_member_added',
            'board_id' => $this->board->id,
            'board_name' => $this->board->name,
            'actor_id' => $this->actor?->id,
            'actor_name' => $this->actor?->name,
        ];
    }

    protected function mailSubject(object $notifiable): string
    {
        return __('projects.notify_board_added_subject', ['board' => $this->board->name]);
    }

    protected function mailAction(object $notifiable): ?array
    {
        return ['label' => __('projects.open_board'), 'url' => $this->url($notifiable)];
    }
}
