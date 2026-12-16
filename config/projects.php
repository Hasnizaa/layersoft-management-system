<?php

return [
    // Whether non-admin users may create boards (creator becomes owner).
    'users_can_create_boards' => false,

    // Board background palette. Keys (not raw hex) are stored in DB and validated by Form Requests.
    'board_colors' => [
        'brand' => ['hex' => '#c8102e', 'label_key' => 'projects.color.brand'],
        'slate' => ['hex' => '#2b2b2b', 'label_key' => 'projects.color.slate'],
        'blue' => ['hex' => '#2563eb', 'label_key' => 'projects.color.blue'],
        'green' => ['hex' => '#16a34a', 'label_key' => 'projects.color.green'],
        'orange' => ['hex' => '#ea580c', 'label_key' => 'projects.color.orange'],
        'purple' => ['hex' => '#7c3aed', 'label_key' => 'projects.color.purple'],
        'teal' => ['hex' => '#0f766e', 'label_key' => 'projects.color.teal'],
        'pink' => ['hex' => '#db2777', 'label_key' => 'projects.color.pink'],
    ],

    // Label color palette (separate from board colors).
    'label_colors' => [
        'green' => ['hex' => '#22c55e', 'label_key' => 'projects.color.green'],
        'yellow' => ['hex' => '#eab308', 'label_key' => 'projects.color.yellow'],
        'orange' => ['hex' => '#f97316', 'label_key' => 'projects.color.orange'],
        'red' => ['hex' => '#ef4444', 'label_key' => 'projects.color.red'],
        'purple' => ['hex' => '#a855f7', 'label_key' => 'projects.color.purple'],
        'blue' => ['hex' => '#3b82f6', 'label_key' => 'projects.color.blue'],
        'teal' => ['hex' => '#14b8a6', 'label_key' => 'projects.color.teal'],
        'gray' => ['hex' => '#94a3b8', 'label_key' => 'projects.color.gray'],
        'pink' => ['hex' => '#ec4899', 'label_key' => 'projects.color.pink'],
        'indigo' => ['hex' => '#6366f1', 'label_key' => 'projects.color.indigo'],
    ],

    // Default list templates.
    'templates' => [
        'empty' => [
            'label_key' => 'projects.template_empty',
            'lists' => [],
        ],
        'basic' => [
            'label_key' => 'projects.template_basic',
            'lists' => [
                'projects.list_todo',
                'projects.list_doing',
                'projects.list_review',
                'projects.list_done',
            ],
        ],
    ],
];
