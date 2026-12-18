<?php

namespace App\Notifications;

use App\Models\BoardMilestone;

class ProjectMilestoneNotification extends AppNotification
{
    public function __construct(
        public readonly BoardMilestone $milestone,
        public readonly string $phase,
    ) {}

    public function eventKey(): string
    {
        return 'project.milestone_due';
    }

    protected function title(object $notifiable): string
    {
        return $this->isOverdue()
            ? __('projects.milestone_overdue_subject', ['title' => $this->milestone->title])
            : __('projects.milestone_due_soon_subject', ['title' => $this->milestone->title]);
    }

    protected function body(object $notifiable): string
    {
        return $this->message();
    }

    protected function url(object $notifiable): string
    {
        return route('projects.boards.show', $this->milestone->board);
    }

    protected function extraData(object $notifiable): array
    {
        return [
            'type' => 'project_milestone',
            'phase' => $this->phase,
            'milestone_id' => $this->milestone->id,
            'milestone_title' => $this->milestone->title,
            'board_id' => $this->milestone->board->id,
            'board_name' => $this->milestone->board->name,
            'due_date' => $this->milestone->due_date->format('Y-m-d'),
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
        return $this->isOverdue()
            ? __('projects.milestone_overdue_body', [
                'title' => $this->milestone->title,
                'board' => $this->milestone->board->name,
                'due' => $this->milestone->due_date->format('d/m/Y'),
            ])
            : __('projects.milestone_due_soon_body', [
                'title' => $this->milestone->title,
                'board' => $this->milestone->board->name,
                'due' => $this->milestone->due_date->format('d/m/Y'),
            ]);
    }

    private function isOverdue(): bool
    {
        return $this->phase === 'overdue';
    }
}
