<?php

return [
    'page_title' => 'Household & GPS Map',
    'heading' => 'Household & GPS Quota Map',
    'subheading' => 'Track registered houses (15m radius per point), areas with no Atlas recordings yet, and remaining 50-hour approved quota.',
    'export_csv' => 'Export CSV',

    'kpi' => [
        'total_households' => 'Total Houses (15m)',
        'regions_count' => ':count Cities/Regencies',
        'never_recorded' => 'Never Recorded Atlas',
        'never_recorded_hint' => 'Points with no recordings yet',
        'near_limit' => 'Near Limit',
        'near_limit_hint' => 'Remaining ≤ 10 hours',
        'quota_full' => 'Quota Full (≥50h)',
        'quota_full_hint' => 'Stop recording at this point',
        'total_remaining' => 'Total Remaining Quota',
        'total_used' => 'Used: :hours h approved',
    ],

    'map' => [
        'title' => 'House Distribution Map (15m Radius)',
        'legend_never_recorded' => 'Never Recorded Atlas',
        'legend_active' => 'Active (Safe)',
        'legend_near_limit' => 'Near Limit',
        'legend_quota_full' => 'Quota Full',
        'popup_approved' => 'Approved:',
        'popup_remaining' => 'Remaining Quota:',
        'popup_accounts' => 'Accounts (:count):',
        'hour_short' => 'h',
        'hour_word' => 'hrs',
    ],

    'filters' => [
        'search_placeholder' => 'Search code, name, address, worker...',
        'all_status' => 'All Atlas Statuses',
        'status_never_recorded' => 'Never Recorded Atlas',
        'status_active' => 'Active (Quota Safe)',
        'status_near_limit' => 'Near Limit (≤ 10 hrs)',
        'status_quota_full' => 'Quota Full (≥ 50 hrs)',
        'all_provinces' => 'All Provinces',
        'all_cities' => 'All Cities/Regencies',
        'filter_btn' => 'Filter',
        'reset_btn' => 'Reset',
    ],

    'table' => [
        'col_household' => 'Household & Area',
        'col_workers' => 'Accounts / Workers at This Point',
        'col_quota' => 'Approved / Remaining Quota',
        'col_status' => 'Atlas Status',
        'col_actions' => 'Actions',
        'no_workers' => 'No linked accounts yet',
        'hours_of' => ':approved / :quota hrs',
        'remaining_short' => ':hours h left',
        'pending_hours' => 'Pending: :hours hrs',
        'view_on_map' => 'View on Map',
        'edit_quota' => 'Set Quota',
        'empty' => 'No Household/GPS data matches the filter. Data will be populated automatically when workers fill in their address & GPS during onboarding or on their Profile page.',
    ],

    'modal' => [
        'title' => 'Set Quota',
        'name_label' => 'Household Name',
        'quota_label' => 'Maximum Quota (Approved Hours)',
        'notes_label' => 'Notes',
        'cancel' => 'Cancel',
        'save' => 'Save',
    ],

    'status' => [
        'never_recorded' => 'Never Recorded Atlas',
        'quota_full' => 'Quota Full (≥ 50h)',
        'near_limit' => 'Near Limit',
        'active' => 'Active • Quota Safe',
    ],

    'messages' => [
        'quota_updated' => 'Quota settings for :code have been updated.',
    ],

    'csv' => [
        'code' => 'Household Code',
        'name' => 'Household Name',
        'province' => 'Province',
        'city' => 'City/Regency',
        'district' => 'District',
        'address' => 'Address',
        'latitude' => 'Latitude',
        'longitude' => 'Longitude',
        'workers_count' => 'Account Count',
        'workers_list' => 'Worker List',
        'approved_hours' => 'Approved Hours',
        'quota_hours' => 'Max Quota (Hours)',
        'remaining_hours' => 'Remaining Quota (Hours)',
        'status' => 'Atlas Status',
    ],
];
