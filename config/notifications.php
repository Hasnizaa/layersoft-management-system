<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Registered Notification Events
    |--------------------------------------------------------------------------
    |
    | Every internal notification must extend AppNotification and be registered
    | here. Each event defines its module group, translation keys, audience
    | (admin | user | both), default channels, and whether it is locked.
    |
    */
    // Group metadata used by the bell, notification list and settings page.
    'groups' => [
        'leave' => ['label_key' => 'notifications.groups.leave', 'icon' => 'calendar-days'],
        'claim' => ['label_key' => 'notifications.groups.claim', 'icon' => 'receipt'],
        'memo' => ['label_key' => 'notifications.groups.memo', 'icon' => 'document-text'],
        'project' => ['label_key' => 'notifications.groups.project', 'icon' => 'view-columns'],
        'helpdesk' => ['label_key' => 'notifications.groups.helpdesk', 'icon' => 'chat-bubble'],
    ],

    'events' => [
        // Leave (Cuti)
        'leave.submitted' => [
            'key' => 'leave.submitted',
            'group' => 'leave',
            'label_key' => 'notifications.events.leave_submitted.label',
            'description_key' => 'notifications.events.leave_submitted.description',
            'audience' => 'admin',
            'default_channels' => ['database', 'mail'],
            'locked' => false,
        ],
        'leave.decided' => [
            'key' => 'leave.decided',
            'group' => 'leave',
            'label_key' => 'notifications.events.leave_decided.label',
            'description_key' => 'notifications.events.leave_decided.description',
            'audience' => 'user',
            'default_channels' => ['database', 'mail'],
            'locked' => true,
        ],

        // Claim (Tuntutan)
        'claim.submitted' => [
            'key' => 'claim.submitted',
            'group' => 'claim',
            'label_key' => 'notifications.events.claim_submitted.label',
            'description_key' => 'notifications.events.claim_submitted.description',
            'audience' => 'admin',
            'default_channels' => ['database', 'mail'],
            'locked' => false,
        ],
        'claim.decided' => [
            'key' => 'claim.decided',
            'group' => 'claim',
            'label_key' => 'notifications.events.claim_decided.label',
            'description_key' => 'notifications.events.claim_decided.description',
            'audience' => 'user',
            'default_channels' => ['database', 'mail'],
            'locked' => true,
        ],

        // Memo
        'memo.published' => [
            'key' => 'memo.published',
            'group' => 'memo',
            'label_key' => 'notifications.events.memo_published.label',
            'description_key' => 'notifications.events.memo_published.description',
            'audience' => 'both',
            'default_channels' => ['database'],
            'locked' => false,
        ],

        // Project (Projek)
        'project.card_assigned' => [
            'key' => 'project.card_assigned',
            'group' => 'project',
            'label_key' => 'notifications.events.project_card_assigned.label',
            'description_key' => 'notifications.events.project_card_assigned.description',
            'audience' => 'both',
            'default_channels' => ['database', 'mail'],
            'locked' => false,
        ],
        'project.board_member_added' => [
            'key' => 'project.board_member_added',
            'group' => 'project',
            'label_key' => 'notifications.events.project_board_member_added.label',
            'description_key' => 'notifications.events.project_board_member_added.description',
            'audience' => 'both',
            'default_channels' => ['database', 'mail'],
            'locked' => false,
        ],
        'project.comment' => [
            'key' => 'project.comment',
            'group' => 'project',
            'label_key' => 'notifications.events.project_comment.label',
            'description_key' => 'notifications.events.project_comment.description',
            'audience' => 'both',
            'default_channels' => ['database'],
            'locked' => false,
        ],
        'project.due_soon' => [
            'key' => 'project.due_soon',
            'group' => 'project',
            'label_key' => 'notifications.events.project_due_soon.label',
            'description_key' => 'notifications.events.project_due_soon.description',
            'audience' => 'both',
            'default_channels' => ['database', 'mail'],
            'locked' => false,
        ],
        'project.overdue' => [
            'key' => 'project.overdue',
            'group' => 'project',
            'label_key' => 'notifications.events.project_overdue.label',
            'description_key' => 'notifications.events.project_overdue.description',
            'audience' => 'both',
            'default_channels' => ['database', 'mail'],
            'locked' => false,
        ],
        'project.milestone_due' => [
            'key' => 'project.milestone_due',
            'group' => 'project',
            'label_key' => 'notifications.events.project_milestone_due.label',
            'description_key' => 'notifications.events.project_milestone_due.description',
            'audience' => 'both',
            'default_channels' => ['database', 'mail'],
            'locked' => false,
        ],
        'project.deadline_near' => [
            'key' => 'project.deadline_near',
            'group' => 'project',
            'label_key' => 'notifications.events.project_deadline_near.label',
            'description_key' => 'notifications.events.project_deadline_near.description',
            'audience' => 'both',
            'default_channels' => ['database', 'mail'],
            'locked' => false,
        ],

        // Helpdesk (Meja Bantuan)
        'ticket.new' => [
            'key' => 'ticket.new',
            'group' => 'helpdesk',
            'label_key' => 'notifications.events.ticket_new.label',
            'description_key' => 'notifications.events.ticket_new.description',
            'audience' => 'admin',
            'default_channels' => ['database', 'mail'],
            'locked' => false,
        ],
        'ticket.assigned' => [
            'key' => 'ticket.assigned',
            'group' => 'helpdesk',
            'label_key' => 'notifications.events.ticket_assigned.label',
            'description_key' => 'notifications.events.ticket_assigned.description',
            'audience' => 'both',
            'default_channels' => ['database', 'mail'],
            'locked' => false,
        ],
        'ticket.client_reply' => [
            'key' => 'ticket.client_reply',
            'group' => 'helpdesk',
            'label_key' => 'notifications.events.ticket_client_reply.label',
            'description_key' => 'notifications.events.ticket_client_reply.description',
            'audience' => 'both',
            'default_channels' => ['database', 'mail'],
            'locked' => false,
        ],
        'ticket.sla_breach' => [
            'key' => 'ticket.sla_breach',
            'group' => 'helpdesk',
            'label_key' => 'notifications.events.ticket_sla_breach.label',
            'description_key' => 'notifications.events.ticket_sla_breach.description',
            'audience' => 'admin',
            'default_channels' => ['database', 'mail'],
            'locked' => false,
        ],
    ],
];
