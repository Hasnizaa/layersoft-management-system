<?php

namespace App\Notifications;

use App\Models\Claim;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ClaimDecidedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Claim $claim,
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
        $locale = $notifiable->locale ?? app()->getLocale();
        $statusLabel = $this->claim->status === Claim::STATUS_APPROVED
            ? __('status.approved', [], $locale)
            : __('status.rejected', [], $locale);
        $amount = number_format((float) $this->claim->total_amount, 2);

        $mail = (new MailMessage)
            ->subject(__('Claim Decision: :status', ['status' => $statusLabel], $locale))
            ->greeting(__('Hello,', [], $locale))
            ->line(__('Your claim ":title" (RM :amount) has been :status.', [
                'title' => $this->claim->title,
                'amount' => $amount,
                'status' => strtolower($statusLabel),
            ], $locale));

        if ($this->claim->admin_remarks) {
            $mail->line(__('Admin Remarks: :remarks', ['remarks' => $this->claim->admin_remarks], $locale));
        }

        return $mail->action(__('View Claim', [], $locale), route('claims.show', $this->claim));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $locale = $notifiable->locale ?? app()->getLocale();
        $statusLabel = $this->claim->status === Claim::STATUS_APPROVED
            ? __('status.approved', [], $locale)
            : __('status.rejected', [], $locale);
        $amount = number_format((float) $this->claim->total_amount, 2);

        return [
            'title' => __('Claim :status', ['status' => $statusLabel], $locale),
            'message' => __('Claim ":title" (RM :amount) has been :status.', [
                'title' => $this->claim->title,
                'amount' => $amount,
                'status' => strtolower($statusLabel),
            ], $locale),
            'url' => route('claims.show', $this->claim),
            'claim_id' => $this->claim->id,
        ];
    }
}
