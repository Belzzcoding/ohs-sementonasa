<?php

return [
    'hari_auth' => (int) filter_var(env('OHS_AUTH_DAYS', 30), FILTER_VALIDATE_INT),
    'hari_aktivitas' => (int) filter_var(env('OHS_ACTIVITY_DAYS', 90), FILTER_VALIDATE_INT),
    'bersihkan' => env('OHS_AUTO_CLEANUP', false) === true,

    // Kosong berarti tidak membatasi domain. Gunakan daftar domain resmi tanpa @.
    'domain_email' => array_values(array_filter(array_map(
        'trim', explode(',', strtolower((string) env('OHS_EMAIL_DOMAINS', '')))
    ))),

    'portal' => [
        [
            'title' => 'Inspeksi Terpadu',
            'desc' => 'Akses halaman utama Inspeksi Terpadu.',
            'url' => 'https://script.google.com/macros/s/AKfycbyEGYkhHAQK7JfIJdCPF30lGxvMW9WYoTiC6Usva2_DgdzfK37Kenl1ZqTct-wAbHOg/exec',
            'image' => 'assets/img/login-pabrik.png',
            'icon' => 'external-link',
        ],
        [
            'title' => 'APD K3',
            'desc' => 'Akses halaman utama APD K3.',
            'url' => '',
            'image' => '',
            'icon' => 'external-link',
        ],
    ],
];
