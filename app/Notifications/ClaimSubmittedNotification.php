<?php

namespace App\Notifications;

use App\Models\Claim;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ClaimSubmittedNotification extends Notification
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
        $this->claim->loadMissing('user');
        $locale = $notifiable->locale ?? app()->getLocale();
        $amount = number_format((float) $this->claim->total_amount, 2);

        return (new MailMessage)
            ->subject(__('New Claim - :name', ['name' => $this->claim->user->name], $locale))
            ->greeting(__('Hello,', [], $locale))
            ->line(__(':name has submitted claim ":title".', [
                'name' => $this->claim->user->name,
                'title' => $this->claim->title,
            ], $locale))
            ->line(__('Claim Amount: RM :amount', ['amount' => $amount], $locale))
            ->action(__('Review Claim', [], $locale), route('admin.claims.show', $this->claim));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $this->claim->loadMissing('user');
        $locale = $notifiable->locale ?? app()->getLocale();
        $amount = number_format((float) $this->claim->total_amount, 2);

        return [
            'title' => __('New Claim', [], $locale),
            'message' => __(':name submitted claim ":title" (RM :amount).', [
                'name' => $this->claim->user->name,
                'title' => $this->claim->title,
                'amount' => $amount,
            ], $locale),
            'url' => route('admin.claims.show', $this->claim),
            'claim_id' => $this->claim->id,
        ];
    }
}
