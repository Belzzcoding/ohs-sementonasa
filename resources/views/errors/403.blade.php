@include('errors.halaman', [
    'kode' => 403,
    'judul' => 'Akses dibatasi',
    'pesan' => 'Akunmu tidak memiliki izin untuk tindakan ini. Jika kamu memerlukan akses, hubungi Super Admin Unit OHS.',
    'tujuan' => '/dashboard',
    'aksi' => 'Kembali ke dashboard',
])
