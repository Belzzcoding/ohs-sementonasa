<?php

return [
    'hari_auth' => (int) filter_var(env('OHS_AUTH_DAYS', 30), FILTER_VALIDATE_INT),
    'hari_aktivitas' => (int) filter_var(env('OHS_ACTIVITY_DAYS', 90), FILTER_VALIDATE_INT),
    'bersihkan' => env('OHS_AUTO_CLEANUP', false) === true,

    // Kosong berarti tidak membatasi domain. Gunakan daftar domain resmi tanpa @.
    'domain_email' => array_values(array_filter(array_map(
        'trim', explode(',', strtolower((string) env('OHS_EMAIL_DOMAINS', '')))
    ))),
];
