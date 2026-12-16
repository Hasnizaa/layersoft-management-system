<?php

namespace App\Notifications;

use App\Models\LeaveRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LeaveRequestDecidedNotification extends Notification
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
        $this->leaveRequest->loadMissing(['leaveType']);
        $locale = $notifiable->locale ?? app()->getLocale();
        $statusLabel = $this->leaveRequest->status === LeaveRequest::STATUS_APPROVED
            ? __('status.approved', [], $locale)
            : __('status.rejected', [], $locale);

        $mail = (new MailMessage)
            ->subject(__('Leave Request Decision: :status', ['status' => $statusLabel], $locale))
            ->greeting(__('Hello,', [], $locale))
            ->line(__('Your :type request for :start - :end (:days days) has been :status.', [
                'type' => $this->leaveRequest->leaveType->name,
                'start' => $this->leaveRequest->start_date->format('d/m/Y'),
                'end' => $this->leaveRequest->end_date->format('d/m/Y'),
                'days' => $this->leaveRequest->days,
                'status' => strtolower($statusLabel),
            ], $locale));

        if ($this->leaveRequest->admin_remarks) {
            $mail->line(__('Admin Remarks: :remarks', ['remarks' => $this->leaveRequest->admin_remarks], $locale));
        }

        return $mail->action(__('View My Leave', [], $locale), route('modules.leave'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $this->leaveRequest->loadMissing(['leaveType']);
        $locale = $notifiable->locale ?? app()->getLocale();
        $statusLabel = $this->leaveRequest->status === LeaveRequest::STATUS_APPROVED
            ? __('status.approved', [], $locale)
            : __('status.rejected', [], $locale);

        return [
            'title' => __('Leave Request :status', ['status' => $statusLabel], $locale),
            'message' => __('Your :type request (:days days) has been :status.', [
                'type' => $this->leaveRequest->leaveType->name,
                'days' => $this->leaveRequest->days,
                'status' => strtolower($statusLabel),
            ], $locale),
            'url' => route('modules.leave'),
            'leave_request_id' => $this->leaveRequest->id,
        ];
    }
}
