<?php

return [
    'version' => '1.0.0',
    'released_at' => '2026-12-04',

    'support' => [
        'name' => env('SUPPORT_NAME', 'Tim Support Aplikasi'),
        'phone' => env('SUPPORT_PHONE', '0812-0000-0000'),
        'whatsapp' => env('SUPPORT_WHATSAPP', '6281200000000'),
        'email' => env('SUPPORT_EMAIL', 'support@example.com'),
        'hours' => env('SUPPORT_HOURS', 'Senin–Sabtu, 08.00–17.00 WIB'),
    ],

    'license' => [
        'owner' => env('LICENSE_OWNER', 'Hotel Nusantara'),
        'type' => env('LICENSE_TYPE', 'Tahunan'),
        'key' => env('LICENSE_KEY', 'DEMO-0000-0000-0000'),
        'expires_at' => env('LICENSE_EXPIRES_AT', '2027-12-31'),
    ],

    // Pilihan kategori input manual keuangan.
    'income_categories' => ['Lain-lain', 'Sewa Ruangan', 'Parkir', 'Penjualan'],
    'expense_categories' => ['Listrik', 'Air', 'Gaji', 'Perlengkapan', 'Perawatan', 'Internet', 'Konsumsi', 'Lain-lain'],
];
