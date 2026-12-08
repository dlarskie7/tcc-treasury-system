<?php
/** Treasury personnel sidebar. */
return [
    ['route' => 'treasury/dashboard', 'key' => 'dashboard', 'icon' => 'dashboard', 'label' => 'Dashboard'],

    ['section' => 'Cashiering'],
    ['route' => 'treasury/payments/new',  'key' => 'accept',       'icon' => 'payment',      'label' => 'Accept Payment'],
    ['route' => 'treasury/transactions', 'key' => 'transactions', 'icon' => 'transactions', 'label' => 'Transactions'],

    ['section' => 'Student Accounts'],
    ['route' => 'treasury/balances',   'key' => 'balances',   'icon' => 'ledger',     'label' => 'Student Ledgers'],
    ['route' => 'treasury/assessment', 'key' => 'assessment', 'icon' => 'assessment', 'label' => 'Fee Assessment'],
    ['route' => 'treasury/clearance',  'key' => 'clearance',  'icon' => 'clearance',  'label' => 'Clearance Verification'],

    ['section' => 'Reports'],
    ['route' => 'treasury/reports',       'key' => 'reports',       'icon' => 'reports',       'label' => 'Financial Reports'],
    ['route' => 'treasury/announcements', 'key' => 'announcements', 'icon' => 'announcements', 'label' => 'Announcements'],
];
