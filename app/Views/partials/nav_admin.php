<?php
/** Admin sidebar: each link has a route, an active-key, an icon and a label; 'section' entries are headings. */
return [
    ['route' => 'admin/dashboard', 'key' => 'dashboard', 'icon' => 'dashboard', 'label' => 'Dashboard'],

    ['section' => 'Monitoring'],
    ['route' => 'admin/transactions', 'key' => 'transactions', 'icon' => 'transactions', 'label' => 'Transactions'],
    ['route' => 'admin/balances',     'key' => 'balances',     'icon' => 'ledger',       'label' => 'Student Balances'],
    ['route' => 'admin/reports',      'key' => 'reports',      'icon' => 'reports',      'label' => 'Financial Reports'],

    ['section' => 'Accounts'],
    ['route' => 'admin/students', 'key' => 'students', 'icon' => 'students', 'label' => 'Students'],
    ['route' => 'admin/staff',    'key' => 'staff',    'icon' => 'staff',    'label' => 'Treasury & Admin Staff'],

    ['section' => 'Setup'],
    ['route' => 'admin/courses',   'key' => 'courses',   'icon' => 'courses', 'label' => 'Courses'],
    ['route' => 'admin/terms',     'key' => 'terms',     'icon' => 'terms',   'label' => 'School Terms'],
    ['route' => 'admin/fee-types', 'key' => 'fee_types', 'icon' => 'fees',    'label' => 'Fee Types'],

    ['section' => 'System'],
    ['route' => 'admin/announcements', 'key' => 'announcements', 'icon' => 'announcements', 'label' => 'Announcements'],
    ['route' => 'admin/activity-logs', 'key' => 'activity_logs', 'icon' => 'activity_logs', 'label' => 'Activity Logs'],
    ['route' => 'admin/settings',      'key' => 'settings',      'icon' => 'settings',      'label' => 'Settings'],
];
