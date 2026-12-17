<?php

namespace App\Notifications;

use App\Models\Board;
use App\Models\BoardMilestone;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProjectMilestoneNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly BoardMilestone $milestone,
        public readonly string $phase,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $locale = $notifiable->locale ?? app()->getLocale();
        $board = $this->milestone->board;
        $due = $this->milestone->due_date->format('d/m/Y');
        $isOverdue = $this->phase === 'overdue';
        $subject = __($isOverdue ? 'projects.milestone_overdue_subject' : 'projects.milestone_due_soon_subject', ['title' => $this->milestone->title], $locale);
        $body = __($isOverdue ? 'projects.milestone_overdue_body' : 'projects.milestone_due_soon_body', ['title' => $this->milestone->title, 'board' => $board->name, 'due' => $due], $locale);

        return (new MailMessage)
            ->subject($subject)
            ->greeting(__('notifications.greeting', ['name' => $notifiable->name], $locale))
            ->line($body)
            ->action(__('projects.open_board', [], $locale), route('projects.boards.show', $board))
            ->line(__('notifications.thank_you', [], $locale));
    }

    public function toArray(object $notifiable): array
    {
        $board = $this->milestone->board;
        $due = $this->milestone->due_date->format('d/m/Y');
        $isOverdue = $this->phase === 'overdue';
        return [
            'type' => 'project_milestone',
            'phase' => $this->phase,
            'milestone_id' => $this->milestone->id,
            'milestone_title' => $this->milestone->title,
            'board_id' => $board->id,
            'board_name' => $board->name,
            'due_date' => $this->milestone->due_date->format('Y-m-d'),
            'url' => route('projects.boards.show', $board),
            'message' => __($isOverdue ? 'projects.milestone_overdue_body' : 'projects.milestone_due_soon_body', [
                'title' => $this->milestone->title,
                'board' => $board->name,
                'due' => $due,
            ], $notifiable->locale ?? app()->getLocale()),
        ];
    }
}
