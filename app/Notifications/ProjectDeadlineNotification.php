<?php

namespace App\Notifications;

use App\Models\Board;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProjectDeadlineNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Board $board,
        public readonly string $phase,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $locale = $notifiable->locale ?? app()->getLocale();
        $due = $this->board->end_date?->format('d/m/Y') ?? '';
        $isOverdue = $this->phase === 'overdue';
        $subject = __($isOverdue ? 'projects.project_overdue_subject' : 'projects.project_due_soon_subject', ['board' => $this->board->name], $locale);
        $body = __($isOverdue ? 'projects.project_overdue_body' : 'projects.project_due_soon_body', ['board' => $this->board->name, 'due' => $due], $locale);

        return (new MailMessage)
            ->subject($subject)
            ->greeting(__('notifications.greeting', ['name' => $notifiable->name], $locale))
            ->line($body)
            ->action(__('projects.open_board', [], $locale), route('projects.boards.show', $this->board))
            ->line(__('notifications.thank_you', [], $locale));
    }

    public function toArray(object $notifiable): array
    {
        $due = $this->board->end_date?->format('d/m/Y') ?? '';
        $isOverdue = $this->phase === 'overdue';
        return [
            'type' => 'project_deadline',
            'phase' => $this->phase,
            'board_id' => $this->board->id,
            'board_deadline_id' => $this->board->id,
            'board_name' => $this->board->name,
            'due_date' => $this->board->end_date?->format('Y-m-d'),
            'url' => route('projects.boards.show', $this->board),
            'message' => __($isOverdue ? 'projects.project_overdue_body' : 'projects.project_due_soon_body', [
                'board' => $this->board->name,
                'due' => $due,
            ], $notifiable->locale ?? app()->getLocale()),
        ];
    }
}
