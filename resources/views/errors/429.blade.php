@php
    $detik = isset($exception) ? ($exception->getHeaders()['Retry-After'] ?? null) : null;
@endphp
@include('errors.halaman', [
    'kode' => 429,
    'judul' => 'Terlalu banyak permintaan',
    'pesan' => is_numeric($detik) && $detik > 0
        ? "Tunggu sekitar {$detik} detik sejak pesan ini muncul sebelum mencoba lagi."
        : 'Tunggu sebentar sebelum mencoba lagi.',
    'aksi' => 'Ke halaman awal',
])
