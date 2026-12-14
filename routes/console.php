<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// tambah akun melalui perintah artisan (terminal)
Artisan::command('ohs:user', function () {
    $data = [
        'nama_lengkap' => trim(
            $this->ask('Nama lengkap') ?? ''
        ),

        'email' => trim(
            $this->ask('Email') ?? ''
        ),

        'username' => strtolower(trim(
            $this->ask('Username') ?? ''
        )),

        'password' => $this->secret('Password'),
    ];

    $valid = validator($data, [
        'nama_lengkap' => [
            'required',
            'string',
            'max:255',
        ],

        'email' => [
            'required',
            'email',
            'max:255',
            'unique:users,email',
        ],

        'username' => [
            'required',
            'regex:/^[a-z0-9._@-]{1,100}$/D',
            'unique:users,username',
        ],

        'password' => [
            'required',
            'string',
            'min:12',
        ],
    ])->validate();

    if (strlen($valid['password']) > 72) {
        $this->error(
            'Batas password bcrypt adalah 72 byte.'
        );

        return 1;
    }

    \App\Models\User::create($valid);

    $this->info('Akun OHS berhasil dibuat.');

})->purpose('Membuat akun pengguna Dashboard OHS');


// Impor file dokumen
Artisan::command('dokumen:impor {file}', function () {
    $file = $this->argument('file');

    if (! is_file($file) || ! is_readable($file)) {
        $this->error('File config.js tidak ditemukan atau tidak dapat dibaca.');
        return 1;
    }

    $js = file_get_contents($file);

    // Mengambil bagian ohsLinks dan documents.
    if (
        ! preg_match(
            '/const ohsLinks\s*=\s*\{(.*?)\};/s',
            $js,
            $linksBlock
        )
        || ! preg_match(
            '/documents:\s*\[(?=\s*\{)(.*?)\]\s*,\s*quickAccess:/s',
            $js,
            $docsBlock
        )
    ) {
        $this->error('Format config.js tidak cocok dengan arsip OHS.');
        return 1;
    }

    // Mengambil daftar URL yang menggunakan linkKey.
    preg_match_all(
        '/(\w+):\s*"([^"]*)"/',
        $linksBlock[1],
        $pairs
    );

    $links = array_combine($pairs[1], $pairs[2]);

    // Mengambil grup dan masing-masing dokumen.
    $pattern = '/group:\s*"([^"]+)"|title:\s*"([^"]+)",\s*desc:\s*"([^"]*)",\s*icon:\s*"([^"]+)",\s*(url|linkKey):\s*"([^"]*)"/';

    preg_match_all(
        $pattern,
        $docsBlock[1],
        $matches,
        PREG_SET_ORDER
    );

    $groups = [];
    $total = 0;

    foreach ($matches as $m) {
        if ($m[1] !== '') {
            $group = $m[1];
            continue;
        }

        $url = $m[5] === 'linkKey'
            ? ($links[$m[6]] ?? '')
            : $m[6];

        $groups[$group][] = [
            'title' => $m[2],
            'desc'  => $m[3],
            'icon'  => $m[4],
            'url'   => $url,
        ];

        $total++;
    }

    // Memastikan seluruh data dari arsip awal berhasil diambil.
    if ($total !== 39 || count($groups) !== 9) {
        $this->error(
            'Impor dibatalkan. Arsip awal seharusnya berisi 39 dokumen dalam 9 grup.'
        );

        return 1;
    }

    $disk = Storage::disk('local');

    // Mencegah data yang sudah ada tertimpa.
    if ($disk->exists('dokumen.json')) {
        $this->error('dokumen.json sudah ada. Data lama dipertahankan.');
        return 1;
    }

    $json = json_encode(
        $groups,
        JSON_PRETTY_PRINT
        | JSON_UNESCAPED_SLASHES
        | JSON_THROW_ON_ERROR
    );

    if (! $disk->put('dokumen.json', $json)) {
        $this->error('Gagal menyimpan dokumen.json.');
        return 1;
    }

    $this->info('39 dokumen dalam 9 grup berhasil diimpor.');
});
