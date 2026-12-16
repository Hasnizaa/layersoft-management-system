<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class NotificationController extends Controller
{
    /**
     * Mark a single notification as read and redirect to its target URL.
     */
    public function markAsRead(Request $request, string $notification): RedirectResponse
    {
        $record = DatabaseNotification::query()->findOrFail($notification);

        abort_unless(
            (int) $record->notifiable_id === $request->user()->id
            && $record->notifiable_type === $request->user()::class,
            403
        );

        $record->markAsRead();

        $targetUrl = $record->data['url'] ?? route('dashboard');

        return redirect()->to($targetUrl);
    }

    /**
     * Mark all unread notifications for the authenticated user as read.
     */
    public function markAllAsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('status', 'Semua notifikasi telah ditandakan sebagai dibaca.');
    }
}
