<?php

namespace App\Notifications;

use App\Models\Board;

class ProjectDeadlineNotification extends AppNotification
{
    public function __construct(
        public readonly Board $board,
        public readonly string $phase,
    ) {}

    public function eventKey(): string
    {
        return 'project.deadline_near';
    }

    protected function title(object $notifiable): string
    {
        return $this->isOverdue()
            ? __('projects.project_overdue_subject', ['board' => $this->board->name])
            : __('projects.project_due_soon_subject', ['board' => $this->board->name]);
    }

    protected function body(object $notifiable): string
    {
        return $this->message();
    }

    protected function url(object $notifiable): string
    {
        return route('projects.boards.show', $this->board);
    }

    protected function extraData(object $notifiable): array
    {
        return [
            'type' => 'project_deadline',
            'phase' => $this->phase,
            'board_id' => $this->board->id,
            'board_deadline_id' => $this->board->id,
            'board_name' => $this->board->name,
            'due_date' => $this->board->end_date?->format('Y-m-d'),
        ];
    }

    protected function mailSubject(object $notifiable): string
    {
        return $this->title($notifiable);
    }

    protected function mailAction(object $notifiable): ?array
    {
        return ['label' => __('projects.open_board'), 'url' => $this->url($notifiable)];
    }

    private function message(): string
    {
        $due = $this->board->end_date?->format('d/m/Y') ?? '';

        return $this->isOverdue()
            ? __('projects.project_overdue_body', ['board' => $this->board->name, 'due' => $due])
            : __('projects.project_due_soon_body', ['board' => $this->board->name, 'due' => $due]);
    }

    private function isOverdue(): bool
    {
        return $this->phase === 'overdue';
    }
}
