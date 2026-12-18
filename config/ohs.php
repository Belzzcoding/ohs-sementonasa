<?php

return [
    // Kosong berarti tidak membatasi domain. Gunakan daftar domain resmi tanpa @.
    'domain_email' => array_values(array_filter(array_map(
        'trim', explode(',', strtolower((string) env('OHS_EMAIL_DOMAINS', '')))
    ))),
];
