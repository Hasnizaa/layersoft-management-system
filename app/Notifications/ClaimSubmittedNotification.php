<?php

namespace App\Notifications;

use App\Models\Claim;

class ClaimSubmittedNotification extends AppNotification
{
    public function __construct(
        public readonly Claim $claim,
    ) {}

    public function eventKey(): string
    {
        return 'claim.submitted';
    }

    protected function title(object $notifiable): string
    {
        return __('New Claim');
    }

    protected function body(object $notifiable): string
    {
        $this->claim->loadMissing('user');

        return __(':name submitted claim ":title" (RM :amount).', [
            'name' => $this->claim->user->name,
            'title' => $this->claim->title,
            'amount' => $this->amount(),
        ]);
    }

    protected function url(object $notifiable): string
    {
        return route('admin.claims.show', $this->claim);
    }

    protected function extraData(object $notifiable): array
    {
        return ['claim_id' => $this->claim->id];
    }

    protected function mailSubject(object $notifiable): string
    {
        return __('New Claim - :name', ['name' => $this->claim->user?->name ?? '']);
    }

    protected function mailLines(object $notifiable): array
    {
        $this->claim->loadMissing('user');

        return [
            __(':name has submitted claim ":title".', [
                'name' => $this->claim->user->name,
                'title' => $this->claim->title,
            ]),
            __('Claim Amount: RM :amount', ['amount' => $this->amount()]),
        ];
    }

    protected function mailAction(object $notifiable): ?array
    {
        return ['label' => __('Review Claim'), 'url' => $this->url($notifiable)];
    }

    private function amount(): string
    {
        return number_format((float) $this->claim->total_amount, 2);
    }
}
