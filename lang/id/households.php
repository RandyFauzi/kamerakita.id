<?php

return [
    'page_title' => 'Peta Household & GPS',
    'heading' => 'Peta Household & Kuota GPS',
    'subheading' => 'Tracking rumah terdaftar (radius 15m/titik), daerah yang belum mengerjakan Atlas, dan sisa kuota 50 jam approved.',
    'export_csv' => 'Export CSV',

    'kpi' => [
        'total_households' => 'Total Rumah (15m)',
        'regions_count' => ':count Kota/Kabupaten',
        'never_recorded' => 'Belum Pernah Atlas',
        'never_recorded_hint' => 'Titik belum ada rekaman',
        'near_limit' => 'Mendekati Limit',
        'near_limit_hint' => 'Sisa ≤ 10 jam',
        'quota_full' => 'Kuota Penuh (≥50j)',
        'quota_full_hint' => 'Stop rekam di titik ini',
        'total_remaining' => 'Total Sisa Kuota',
        'total_used' => 'Terpakai: :hours j approved',
    ],

    'map' => [
        'title' => 'Peta Sebaran Titik Rumah (Radius 15m)',
        'legend_never_recorded' => 'Belum Pernah Atlas',
        'legend_active' => 'Aktif (Aman)',
        'legend_near_limit' => 'Mendekati Limit',
        'legend_quota_full' => 'Kuota Penuh',
        'popup_approved' => 'Approved:',
        'popup_remaining' => 'Sisa Kuota:',
        'popup_accounts' => 'Akun (:count):',
        'hour_short' => 'j',
        'hour_word' => 'jam',
    ],

    'filters' => [
        'search_placeholder' => 'Cari kode, nama, alamat, worker...',
        'all_status' => 'Semua Status Atlas',
        'status_never_recorded' => 'Belum Pernah Mengerjakan Atlas',
        'status_active' => 'Aktif (Kuota Aman)',
        'status_near_limit' => 'Mendekati Limit (≤ 10 jam)',
        'status_quota_full' => 'Kuota Penuh (≥ 50 jam)',
        'all_provinces' => 'Semua Provinsi',
        'all_cities' => 'Semua Kota/Kabupaten',
        'filter_btn' => 'Filter',
        'reset_btn' => 'Reset',
    ],

    'table' => [
        'col_household' => 'Household & Daerah',
        'col_workers' => 'Akun / Worker di Titik Ini',
        'col_quota' => 'Approved / Sisa Kuota',
        'col_status' => 'Status Atlas',
        'col_actions' => 'Aksi',
        'no_workers' => 'Belum ada akun tertaut',
        'hours_of' => ':approved / :quota jam',
        'remaining_short' => 'Sisa :hoursj',
        'pending_hours' => 'Pending: :hours jam',
        'view_on_map' => 'Lihat di Peta',
        'edit_quota' => 'Atur Kuota',
        'empty' => 'Belum ada data Household/GPS yang sesuai filter. Data akan otomatis terisi saat worker mengisi alamat & GPS saat onboarding atau di halaman Profil.',
    ],

    'modal' => [
        'title' => 'Atur Kuota',
        'name_label' => 'Nama Household',
        'quota_label' => 'Kuota Maksimal (Jam Approved)',
        'notes_label' => 'Catatan',
        'cancel' => 'Batal',
        'save' => 'Simpan',
    ],

    'status' => [
        'never_recorded' => 'Belum Pernah Atlas',
        'quota_full' => 'Kuota Penuh (≥ 50j)',
        'near_limit' => 'Mendekati Limit',
        'active' => 'Aktif • Kuota Aman',
    ],

    'messages' => [
        'quota_updated' => 'Pengaturan kuota :code berhasil diperbarui.',
    ],

    'csv' => [
        'code' => 'Kode Household',
        'name' => 'Nama Household',
        'province' => 'Provinsi',
        'city' => 'Kota/Kabupaten',
        'district' => 'Kecamatan',
        'address' => 'Alamat',
        'latitude' => 'Latitude',
        'longitude' => 'Longitude',
        'workers_count' => 'Jumlah Akun',
        'workers_list' => 'Daftar Worker',
        'approved_hours' => 'Approved Hours',
        'quota_hours' => 'Kuota Maks (Jam)',
        'remaining_hours' => 'Sisa Kuota (Jam)',
        'status' => 'Status Atlas',
    ],
];
