<?php

namespace App\Notifications;

use App\Models\Claim;

class ClaimDecidedNotification extends AppNotification
{
    public function __construct(
        public readonly Claim $claim,
    ) {}

    public function eventKey(): string
    {
        return 'claim.decided';
    }

    protected function title(object $notifiable): string
    {
        return __('Claim :status', ['status' => $this->statusLabel()]);
    }

    protected function body(object $notifiable): string
    {
        return __('Claim ":title" (RM :amount) has been :status.', [
            'title' => $this->claim->title,
            'amount' => $this->amount(),
            'status' => mb_strtolower($this->statusLabel()),
        ]);
    }

    protected function url(object $notifiable): string
    {
        return route('claims.show', $this->claim);
    }

    protected function extraData(object $notifiable): array
    {
        return ['claim_id' => $this->claim->id];
    }

    protected function mailSubject(object $notifiable): string
    {
        return __('Claim Decision: :status', ['status' => $this->statusLabel()]);
    }

    protected function mailLines(object $notifiable): array
    {
        $lines = [
            __('Your claim ":title" (RM :amount) has been :status.', [
                'title' => $this->claim->title,
                'amount' => $this->amount(),
                'status' => mb_strtolower($this->statusLabel()),
            ]),
        ];

        if ($this->claim->admin_remarks) {
            $lines[] = __('Admin Remarks: :remarks', ['remarks' => $this->claim->admin_remarks]);
        }

        return $lines;
    }

    protected function mailAction(object $notifiable): ?array
    {
        return ['label' => __('View Claim'), 'url' => $this->url($notifiable)];
    }

    private function statusLabel(): string
    {
        return $this->claim->status === Claim::STATUS_APPROVED
            ? __('status.approved')
            : __('status.rejected');
    }

    private function amount(): string
    {
        return number_format((float) $this->claim->total_amount, 2);
    }
}
