@include('errors.halaman', [
    'kode' => 404,
    'judul' => 'Halaman tidak ditemukan',
    'pesan' => 'Link mungkin sudah berubah atau data yang kamu cari tidak lagi tersedia. Buka dashboard untuk memilih menu yang sesuai.',
    'tujuan' => '/dashboard',
    'aksi' => 'Buka dashboard',
])
