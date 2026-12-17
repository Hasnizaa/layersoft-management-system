<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Team leave visibility
    |--------------------------------------------------------------------------
    | 'all' = all staff can see coworkers' approved leave (name + leave code only).
    | 'own' = users see only their own approved leave; admins always see all.
    */
    'team_leave_visibility' => env('CALENDAR_TEAM_LEAVE_VISIBILITY', 'all'),

    // Google Calendar links (no API / no credentials).
    'google_calendar_url' => env('GOOGLE_CALENDAR_URL', 'https://calendar.google.com'),
    // Embed URL from Google Calendar > Settings > Integrate calendar > Embed code (src value).
    'google_calendar_embed_url' => env('GOOGLE_CALENDAR_EMBED_URL', ''),

    // Event colors (Tailwind-friendly hex values).
    'colors' => [
        'leave' => '#f97316',    // orange
        'meeting' => '#3b82f6',  // blue
        'event' => '#a855f7',    // purple
        'holiday' => '#22c55e',  // green
        'deadline' => '#ef4444', // red
        'project' => '#c8102e',  // brand
        'milestone' => '#7c3aed',// purple
        'card' => '#ef4444',     // red
    ],

    'company_event_types' => [
        'meeting' => 'calendar.types.meeting',
        'event' => 'calendar.types.event',
        'holiday' => 'calendar.types.holiday',
        'deadline' => 'calendar.types.deadline',
    ],
];
