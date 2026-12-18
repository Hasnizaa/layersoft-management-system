<?php

namespace App\Notifications;

use App\Models\LeaveRequest;

class LeaveRequestSubmittedNotification extends AppNotification
{
    public function __construct(
        public readonly LeaveRequest $leaveRequest,
    ) {}

    public function eventKey(): string
    {
        return 'leave.submitted';
    }

    protected function title(object $notifiable): string
    {
        return __('New Leave Request');
    }

    protected function body(object $notifiable): string
    {
        $this->leaveRequest->loadMissing(['user', 'leaveType']);

        return __(':name applied for :type (:days days).', [
            'name' => $this->leaveRequest->user->name,
            'type' => $this->leaveRequest->leaveType->name,
            'days' => $this->leaveRequest->days,
        ]);
    }

    protected function url(object $notifiable): string
    {
        return route('admin.leave-requests.index');
    }

    protected function extraData(object $notifiable): array
    {
        return ['leave_request_id' => $this->leaveRequest->id];
    }

    protected function mailSubject(object $notifiable): string
    {
        return __('New Leave Request - :name', ['name' => $this->leaveRequest->user?->name ?? '']);
    }

    protected function mailLines(object $notifiable): array
    {
        $this->leaveRequest->loadMissing(['user', 'leaveType']);

        return [
            __(':name has submitted a :type request.', [
                'name' => $this->leaveRequest->user->name,
                'type' => $this->leaveRequest->leaveType->name,
            ]),
            __('Date: :start - :end (:days days)', [
                'start' => $this->leaveRequest->start_date->format('d/m/Y'),
                'end' => $this->leaveRequest->end_date->format('d/m/Y'),
                'days' => $this->leaveRequest->days,
            ]),
        ];
    }

    protected function mailAction(object $notifiable): ?array
    {
        return ['label' => __('Review Request'), 'url' => $this->url($notifiable)];
    }
}
