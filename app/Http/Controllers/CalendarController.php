<?php

namespace App\Http\Controllers;

use App\Http\Requests\Calendar\StoreCalendarEventRequest;
use App\Http\Requests\Calendar\UpdateCalendarEventRequest;
use App\Models\CalendarEvent;
use App\Services\CalendarService;
use App\Support\GoogleCalendarEmbed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function __construct(private readonly CalendarService $calendarService)
    {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', CalendarEvent::class);

        return view('calendar.index', [
            'googleCalendarUrl' => (string) config('calendar.google_calendar_url'),
            'googleCalendarEmbedUrl' => GoogleCalendarEmbed::normalize((string) config('calendar.google_calendar_embed_url')),
            'eventTypes' => config('calendar.company_event_types', []),
            'colors' => config('calendar.colors', []),
        ]);
    }

    public function events(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', CalendarEvent::class);

        $validated = $request->validate([
            'start' => ['required', 'date'],
            'end' => ['required', 'date', 'after:start'],
        ]);

        [$start, $end] = $this->calendarService->parseRange($validated['start'], $validated['end']);
        $events = $this->calendarService->events($start, $end, $request->user());

        return response()->json($events);
    }

    public function store(StoreCalendarEventRequest $request): RedirectResponse
    {
        Gate::authorize('create', CalendarEvent::class);

        $data = $request->validated();
        $data['created_by'] = $request->user()->id;

        CalendarEvent::create($data);

        return redirect()->route('modules.calendar')->with('status', __('calendar.event_created'));
    }

    public function update(UpdateCalendarEventRequest $request, CalendarEvent $calendarEvent): RedirectResponse
    {
        Gate::authorize('update', $calendarEvent);

        $calendarEvent->update($request->validated());

        return redirect()->route('modules.calendar')->with('status', __('calendar.event_updated'));
    }

    public function destroy(CalendarEvent $calendarEvent): RedirectResponse
    {
        Gate::authorize('delete', $calendarEvent);

        $calendarEvent->delete();

        return redirect()->route('modules.calendar')->with('status', __('calendar.event_deleted'));
    }
}
