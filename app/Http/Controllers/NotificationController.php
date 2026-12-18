<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * Full notification list with filters and pagination.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $filter = $request->string('filter', 'all')->toString();
        if (! in_array($filter, ['all', 'unread'], true)) {
            $filter = 'all';
        }

        $module = $request->string('module')->toString();
        if ($module !== '' && ! array_key_exists($module, config('notifications.groups', []))) {
            $module = '';
        }

        $query = $user->notifications()->latest();

        if ($filter === 'unread') {
            $query->whereNull('read_at');
        }

        if ($module !== '') {
            $query->where('data->module', $module);
        }

        return view('notifications.index', [
            'notifications' => $query->paginate(15)->withQueryString(),
            'filter' => $filter,
            'module' => $module,
            'groups' => config('notifications.groups', []),
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }

    /**
     * Lightweight dropdown refresh for the header bell.
     */
    public function feed(Request $request): JsonResponse
    {
        $user = $request->user();
        $unreadCount = $user->unreadNotifications()->count();
        $notifications = $user->notifications()->latest()->take(10)->get();

        return response()->json([
            'unread_count' => $unreadCount,
            'html' => view('partials.notifications-menu', [
                'notifications' => $notifications,
                'unreadCount' => $unreadCount,
            ])->render(),
        ]);
    }

    /**
     * Mark a single notification as read and redirect to its target URL.
     */
    public function markAsRead(Request $request, string $notification): RedirectResponse
    {
        $record = $this->ownedNotification($request, $notification);
        $record->markAsRead();

        return redirect()->to($record->data['url'] ?? route('dashboard'));
    }

    /**
     * Mark a notification as unread.
     */
    public function markAsUnread(Request $request, string $notification): RedirectResponse
    {
        $record = $this->ownedNotification($request, $notification);
        $record->forceFill(['read_at' => null])->save();

        return back()->with('status', __('notifications.page.marked_unread'));
    }

    /**
     * Delete a notification.
     */
    public function destroy(Request $request, string $notification): RedirectResponse
    {
        $this->ownedNotification($request, $notification)->delete();

        return back()->with('status', __('notifications.page.deleted'));
    }

    /**
     * Mark all unread notifications for the authenticated user as read.
     */
    public function markAllAsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('status', __('notifications.page.all_read'));
    }

    private function ownedNotification(Request $request, string $notification): DatabaseNotification
    {
        $record = DatabaseNotification::query()->findOrFail($notification);

        abort_unless(
            (int) $record->notifiable_id === $request->user()->id
            && $record->notifiable_type === $request->user()::class,
            403
        );

        return $record;
    }
}
