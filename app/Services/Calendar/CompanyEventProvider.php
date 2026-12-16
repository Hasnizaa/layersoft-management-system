<?php

namespace App\Services\Calendar;

use App\Contracts\CalendarEventProvider;
use App\Models\CalendarEvent;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class CompanyEventProvider implements CalendarEventProvider
{
    public function events(CarbonInterface $start, CarbonInterface $end, User $user): Collection
    {
        return CalendarEvent::query()
            ->where('start_at', '<=', $end)
            ->where(function ($q) use ($start) {
                $q->where('end_at', '>=', $start)
                    ->orWhere(function ($q2) use ($start) {
                        $q2->whereNull('end_at')->where('start_at', '>=', $start);
                    });
            })
            ->get()
            ->map(function (CalendarEvent $event): array {
                $color = (string) (config('calendar.colors.'.$event->type) ?? config('calendar.colors.event', '#a855f7'));
                $payload = [
                    'id' => 'company-'.$event->id,
                    'title' => $event->title,
                    'start' => $event->all_day
                        ? $event->start_at->toDateString()
                        : $event->start_at->format('Y-m-d\TH:i:s'),
                    'allDay' => (bool) $event->all_day,
                    'color' => $color,
                    'extendedProps' => [
                        'source' => 'company',
                        'type' => $event->type,
                        'description' => $event->description,
                        'location' => $event->location,
                        'start_at' => $event->start_at->format('Y-m-d H:i:s'),
                        'end_at' => $event->end_at?->format('Y-m-d H:i:s'),
                        'all_day' => (bool) $event->all_day,
                        'event_id' => $event->id,
                        'can_manage' => (bool) $user->is_admin,
                    ],
                ];

                if ($event->end_at) {
                    $payload['end'] = $event->all_day
                        ? $event->end_at->copy()->addDay()->toDateString() // exclusive for FullCalendar
                        : $event->end_at->format('Y-m-d\TH:i:s');
                }

                return $payload;
            });
    }
}
