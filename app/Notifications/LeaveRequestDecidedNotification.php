<?php

namespace App\Notifications;

use App\Models\LeaveRequest;

class LeaveRequestDecidedNotification extends AppNotification
{
    public function __construct(
        public readonly LeaveRequest $leaveRequest,
    ) {}

    public function eventKey(): string
    {
        return 'leave.decided';
    }

    protected function title(object $notifiable): string
    {
        return __('Leave Request :status', ['status' => $this->statusLabel()]);
    }

    protected function body(object $notifiable): string
    {
        $this->leaveRequest->loadMissing(['leaveType']);

        return __('Your :type request (:days days) has been :status.', [
            'type' => $this->leaveRequest->leaveType->name,
            'days' => $this->leaveRequest->days,
            'status' => mb_strtolower($this->statusLabel()),
        ]);
    }

    protected function url(object $notifiable): string
    {
        return route('modules.leave');
    }

    protected function extraData(object $notifiable): array
    {
        return ['leave_request_id' => $this->leaveRequest->id];
    }

    protected function mailSubject(object $notifiable): string
    {
        return __('Leave Request Decision: :status', ['status' => $this->statusLabel()]);
    }

    protected function mailLines(object $notifiable): array
    {
        $this->leaveRequest->loadMissing(['leaveType']);

        $lines = [
            __('Your :type request for :start - :end (:days days) has been :status.', [
                'type' => $this->leaveRequest->leaveType->name,
                'start' => $this->leaveRequest->start_date->format('d/m/Y'),
                'end' => $this->leaveRequest->end_date->format('d/m/Y'),
                'days' => $this->leaveRequest->days,
                'status' => mb_strtolower($this->statusLabel()),
            ]),
        ];

        if ($this->leaveRequest->admin_remarks) {
            $lines[] = __('Admin Remarks: :remarks', ['remarks' => $this->leaveRequest->admin_remarks]);
        }

        return $lines;
    }

    protected function mailAction(object $notifiable): ?array
    {
        return ['label' => __('View My Leave'), 'url' => $this->url($notifiable)];
    }

    private function statusLabel(): string
    {
        return $this->leaveRequest->status === LeaveRequest::STATUS_APPROVED
            ? __('status.approved')
            : __('status.rejected');
    }
}
