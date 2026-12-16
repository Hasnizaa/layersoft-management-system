<?php

return [
    // Whether non-admin users may create boards (creator becomes owner).
    'users_can_create_boards' => false,

    // Board background palette (keys stored in DB). Colors aligned with Layersoft theme.
    'board_colors' => [
        'slate' => ['label_key' => 'projects.color.slate', 'bg' => '#475569', 'text' => '#ffffff'],
        'brand' => ['label_key' => 'projects.color.brand', 'bg' => '#c8102e', 'text' => '#ffffff'],
        'ocean' => ['label_key' => 'projects.color.ocean', 'bg' => '#0f766e', 'text' => '#ffffff'],
        'forest' => ['label_key' => 'projects.color.forest', 'bg' => '#15803d', 'text' => '#ffffff'],
        'indigo' => ['label_key' => 'projects.color.indigo', 'bg' => '#4f46e5', 'text' => '#ffffff'],
        'plum' => ['label_key' => 'projects.color.plum', 'bg' => '#7e22ce', 'text' => '#ffffff'],
        'rose' => ['label_key' => 'projects.color.rose', 'bg' => '#be123c', 'text' => '#ffffff'],
        'amber' => ['label_key' => 'projects.color.amber', 'bg' => '#b45309', 'text' => '#ffffff'],
    ],

    // Label color palette.
    'label_colors' => [
        'green' => ['label_key' => 'projects.color.green', 'bg' => '#22c55e', 'text' => '#14532d'],
        'yellow' => ['label_key' => 'projects.color.yellow', 'bg' => '#eab308', 'text' => '#713f12'],
        'orange' => ['label_key' => 'projects.color.orange', 'bg' => '#f97316', 'text' => '#7c2d12'],
        'red' => ['label_key' => 'projects.color.red', 'bg' => '#ef4444', 'text' => '#7f1d1d'],
        'purple' => ['label_key' => 'projects.color.purple', 'bg' => '#a855f7', 'text' => '#581c87'],
        'blue' => ['label_key' => 'projects.color.blue', 'bg' => '#3b82f6', 'text' => '#1e3a8a'],
        'teal' => ['label_key' => 'projects.color.teal', 'bg' => '#14b8a6', 'text' => '#134e4a'],
        'gray' => ['label_key' => 'projects.color.gray', 'bg' => '#94a3b8', 'text' => '#1f2937'],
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
