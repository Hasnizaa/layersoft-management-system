<?php

namespace App\Notifications;

use App\Models\LeaveRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LeaveRequestSubmittedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly LeaveRequest $leaveRequest,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->leaveRequest->loadMissing(['user', 'leaveType']);
        $locale = $notifiable->locale ?? app()->getLocale();

        return (new MailMessage)
            ->subject(__('New Leave Request - :name', ['name' => $this->leaveRequest->user->name], $locale))
            ->greeting(__('Hello,', [], $locale))
            ->line(__(':name has submitted a :type request.', [
                'name' => $this->leaveRequest->user->name,
                'type' => $this->leaveRequest->leaveType->name,
            ], $locale))
            ->line(__('Date: :start - :end (:days days)', [
                'start' => $this->leaveRequest->start_date->format('d/m/Y'),
                'end' => $this->leaveRequest->end_date->format('d/m/Y'),
                'days' => $this->leaveRequest->days,
            ], $locale))
            ->action(__('Review Request', [], $locale), route('admin.leave-requests.index'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $this->leaveRequest->loadMissing(['user', 'leaveType']);
        $locale = $notifiable->locale ?? app()->getLocale();

        return [
            'title' => __('New Leave Request', [], $locale),
            'message' => __(':name applied for :type (:days days).', [
                'name' => $this->leaveRequest->user->name,
                'type' => $this->leaveRequest->leaveType->name,
                'days' => $this->leaveRequest->days,
            ], $locale),
            'url' => route('admin.leave-requests.index'),
            'leave_request_id' => $this->leaveRequest->id,
        ];
    }
}
