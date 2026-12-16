<?php

namespace App\Services\Calendar;

use App\Contracts\CalendarEventProvider;
use App\Models\LeaveRequest;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class LeaveEventProvider implements CalendarEventProvider
{
    public function events(CarbonInterface $start, CarbonInterface $end, User $user): Collection
    {
        $visibility = (string) config('calendar.team_leave_visibility', 'all');

        $query = LeaveRequest::query()
            ->with(['user:id,name', 'leaveType:id,code,name'])
            ->where('status', LeaveRequest::STATUS_APPROVED)
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString());

        if (! $user->is_admin && $visibility === 'own') {
            $query->where('user_id', $user->id);
        }

        return $query->get()->map(function (LeaveRequest $leave): array {
            $code = $leave->leaveType?->code ?? 'LEAVE';
            $name = $leave->user?->name ?? '';

            return [
                'id' => 'leave-'.$leave->id,
                'title' => $code.' - '.$name,
                'start' => $leave->start_date->toDateString(),
                // FullCalendar all-day end is exclusive
                'end' => $leave->end_date->copy()->addDay()->toDateString(),
                'allDay' => true,
                'color' => (string) config('calendar.colors.leave', '#f97316'),
                'extendedProps' => [
                    'source' => 'leave',
                    'type' => 'leave',
                    'leave_code' => $code,
                    'staff_name' => $name,
                    'start_date' => $leave->start_date->toDateString(),
                    'end_date' => $leave->end_date->toDateString(),
                    'can_manage' => false,
                ],
            ];
        });
    }
}
