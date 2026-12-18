<?php

namespace App\Http\Controllers;

use App\Http\Requests\Notification\UpdateNotificationSettingsRequest;
use App\Services\NotificationPreferenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationSettingsController extends Controller
{
    public function __construct(private readonly NotificationPreferenceService $preferences) {}

    public function edit(Request $request): View
    {
        return view('settings.notifications', [
            'groups' => $this->preferences->forUser($request->user()),
            'groupMeta' => config('notifications.groups', []),
        ]);
    }

    public function update(UpdateNotificationSettingsRequest $request): RedirectResponse
    {
        $this->preferences->updateForUser($request->user(), $request->validated('events', []));

        return redirect()
            ->route('settings.notifications.edit')
            ->with('status', __('notifications.settings.saved'));
    }

    public function reset(Request $request): RedirectResponse
    {
        $this->preferences->restoreDefaults($request->user());

        return redirect()
            ->route('settings.notifications.edit')
            ->with('status', __('notifications.settings.restored'));
    }
}
