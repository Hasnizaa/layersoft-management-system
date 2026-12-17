<?php

return [
    'statuses' => [
        'open' => ['label' => 'helpdesk.status.open', 'color' => '#2563eb'],
        'in_progress' => ['label' => 'helpdesk.status.in_progress', 'color' => '#d97706'],
        'waiting_client' => ['label' => 'helpdesk.status.waiting_client', 'color' => '#7c3aed'],
        'resolved' => ['label' => 'helpdesk.status.resolved', 'color' => '#16a34a'],
        'closed' => ['label' => 'helpdesk.status.closed', 'color' => '#6b7280'],
    ],

    'priorities' => [
        'low' => ['label' => 'helpdesk.priority.low', 'color' => '#6b7280'],
        'normal' => ['label' => 'helpdesk.priority.normal', 'color' => '#2563eb'],
        'high' => ['label' => 'helpdesk.priority.high', 'color' => '#d97706'],
        'urgent' => ['label' => 'helpdesk.priority.urgent', 'color' => '#dc2626'],
    ],

    'first_response_target_hours' => 24,
    'auto_close_resolved_days' => 7,

    'attachments' => [
        'max_files' => 5,
        'max_kb' => 10240, // 10MB
        'mimes' => ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'zip', 'txt'],
    ],

    'accepting_tickets' => (bool) env('HELPDESK_ACCEPTING_TICKETS', true),
];
