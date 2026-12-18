<?php

namespace App\Notifications;

use App\Models\Memo;

class MemoPublishedNotification extends AppNotification
{
    public function __construct(public readonly Memo $memo) {}

    public function eventKey(): string
    {
        return 'memo.published';
    }

    protected function title(object $notifiable): string
    {
        return __('notifications.memo_published_title', ['title' => $this->memo->title]);
    }

    protected function body(object $notifiable): string
    {
        return __('notifications.memo_published_body', [
            'ref' => $this->memo->ref_no,
            'title' => $this->memo->title,
        ]);
    }

    protected function url(object $notifiable): string
    {
        return route('memos.show', $this->memo);
    }

    protected function extraData(object $notifiable): array
    {
        return [
            'type' => 'memo_published',
            'memo_id' => $this->memo->id,
            'memo_ref_no' => $this->memo->ref_no,
        ];
    }

    protected function mailSubject(object $notifiable): string
    {
        return $this->title($notifiable);
    }

    protected function mailAction(object $notifiable): ?array
    {
        return ['label' => __('notifications.view_details'), 'url' => $this->url($notifiable)];
    }
}
