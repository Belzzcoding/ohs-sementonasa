<?php

use App\AturanPassword;
use App\Models\Dokumen;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('ohs:user', function () {
    $data = [
        'nama_lengkap' => trim($this->ask('Nama lengkap') ?? ''),
        'email' => trim($this->ask('Email') ?? ''),
        'username' => strtolower(trim($this->ask('Username') ?? '')),
        'password' => $this->secret('Password (minimal '.AturanPassword::MIN.' karakter)'),
    ];

    $valid = validator($data, [
        'nama_lengkap' => 'required|string|max:255',
        'email' => 'required|email|max:255|unique:users,email',
        'username' => ['required', 'regex:/^[a-z0-9._@-]{1,100}$/D', 'unique:users,username'],
        'password' => ['bail', 'required', ...AturanPassword::baru()],
    ])->validate();

    $valid['password'] = Hash::make($valid['password']);
    DB::transaction(fn () => User::create($valid)->assignRole('Viewer'));
    $this->info('Akun OHS berhasil dibuat.');
});

Artisan::command('ohs:super-admin {username}', function () {
    $username = strtolower(trim($this->argument('username')));

    return DB::transaction(function () use ($username) {
        $role = Role::where('guard_name', 'web')->where('name', 'Super Admin')->lockForUpdate()->first();
        if (! $role) {
            $this->error('Jalankan RoleSeeder terlebih dahulu.');

            return 1;
        }

        if (User::role($role)->where('active', true)->exists()) {
            $this->error('Super Admin aktif sudah ada. Gunakan Manajemen Pengguna.');

            return 1;
        }

        $user = User::where('username', $username)->where('active', true)->lockForUpdate()->first();
        if (! $user) {
            $this->error('Akun aktif tidak ditemukan.');

            return 1;
        }

        $user->syncRoles($role);
        $user->increment('session_version');
        $this->info("Super Admin pertama ditetapkan untuk {$user->username}. Silakan login kembali.");

        return 0;
    });
})->purpose('Menetapkan Super Admin awal dari akun aktif yang dipilih');

Artisan::command('dokumen:impor {file}', function () {
    $file = $this->argument('file');
    if (! is_file($file) || ! is_readable($file)) {
        $this->error('File config.js tidak ditemukan atau tidak dapat dibaca.');

        return 1;
    }

    $js = file_get_contents($file);
    if (! preg_match('/const ohsLinks\s*=\s*\{(.*?)\};/s', $js, $linksBlock)
        || ! preg_match('/documents:\s*\[(?=\s*\{)(.*?)\]\s*,\s*quickAccess:/s', $js, $docsBlock)) {
        $this->error('Format config.js tidak cocok dengan arsip OHS.');

        return 1;
    }

    preg_match_all('/(\w+):\s*"([^"]*)"/', $linksBlock[1], $pairs);
    $links = array_combine($pairs[1], $pairs[2]);
    $pattern = '/group:\s*"([^"]+)"|title:\s*"([^"]+)",\s*desc:\s*"([^"]*)",\s*icon:\s*"([^"]+)",\s*(url|linkKey):\s*"([^"]*)"/';
    preg_match_all($pattern, $docsBlock[1], $matches, PREG_SET_ORDER);

    $groups = [];
    $total = 0;
    foreach ($matches as $m) {
        if ($m[1] !== '') {
            $group = $m[1];

            continue;
        }
        $url = $m[5] === 'linkKey' ? ($links[$m[6]] ?? '') : $m[6];
        $groups[$group][] = ['title' => $m[2], 'desc' => $m[3], 'icon' => $m[4], 'url' => $url];
        $total++;
    }

    if ($total !== 39 || count($groups) !== 9) {
        $this->error('Impor dibatalkan. Arsip awal seharusnya berisi 39 dokumen dalam 9 grup.');

        return 1;
    }

    $disk = Storage::disk('local');
    if ($disk->exists('dokumen.json')) {
        $this->error('dokumen.json sudah ada. Data lama dipertahankan.');

        return 1;
    }
    $json = json_encode($groups, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    if (! $disk->put('dokumen.json', $json)) {
        $this->error('Gagal menyimpan dokumen.json.');

        return 1;
    }
    $this->info('39 dokumen dalam 9 grup berhasil diimpor.');
});

Artisan::command('dokumen:migrasi', function () {

    $disk = Storage::disk('local');
    $file = 'dokumen.json';

    if (! $disk->exists($file)) {
        $this->error('File dokumen.json tidak ditemukan.');

        return 1;
    }

    if (Dokumen::withTrashed()->exists()) {
        $this->error('Tabel dokumen sudah berisi data. Migrasi dibatalkan.');

        return 1;
    }

    $data = $disk->json($file);

    if (! is_array($data) || empty($data)) {
        $this->error('Format JSON tidak valid atau kosong.');

        return 1;
    }

    $rows = [];
    $now = now();

    foreach ($data as $grup => $items) {
        if (! is_array($items)) {
            $this->error("Format grup {$grup} tidak valid.");

            return 1;
        }

        foreach ($items as $item) {
            $validator = validator([
                'grup' => $grup,
                'judul' => $item['title'] ?? null,
                'deskripsi' => $item['desc'] ?? null,
                'url' => $item['url'] ?? null,
                'ikon' => $item['icon'] ?? 'file-text',
            ], [
                'grup' => ['required', 'string', 'max:100'],
                'judul' => ['required', 'string', 'max:150'],
                'deskripsi' => ['nullable', 'string', 'max:500'],
                'url' => Dokumen::aturanUrl(),
                'ikon' => [
                    'required',
                    'string',
                    'max:50',
                    'regex:/^[a-z0-9-]+$/D',
                ],
            ]);

            if ($validator->fails()) {
                $this->error("Data tidak valid pada grup {$grup}.");

                foreach ($validator->errors()->all() as $error) {
                    $this->line($error);
                }

                return 1;
            }

            $rows[] = [
                ...$validator->validated(),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
    }

    if (empty($rows)) {
        $this->error('Tidak ada dokumen yang dapat dipindahkan.');

        return 1;
    }

    DB::transaction(function () use ($rows) {
        foreach (array_chunk($rows, 100) as $chunk) {
            Dokumen::insert($chunk);
        }
    });

    $this->info(count($rows).' dokumen berhasil dipindahkan.');

    return 0;

})->purpose('Memindahkan katalog dokumen JSON ke database');

Artisan::command('ohs:bersihkan {--jalankan : Hapus baris yang melewati batas retensi}', function () {
    $hapus = $this->option('jalankan');
    if ($hapus && ! config('ohs.bersihkan')) {
        $this->error('Penghapusan belum aktif. Periksa OHS_AUTO_CLEANUP.');

        return 1;
    }

    $auth = config('ohs.hari_auth');
    $data = config('ohs.hari_aktivitas');
    $menit = (int) config('session.lifetime');
    if ($auth < 1 || $data < 1 || $menit < 1 || max($auth, $data) > 36500) {
        $this->error('Gunakan retensi 1–36500 hari dan masa sesi positif.');

        return 1;
    }

    $now = now('UTC')->toImmutable();
    $daftar = [
        "Autentikasi (> $auth hari)" => DB::table('aktivitas')
            ->where('modul', 'sesi')->where('waktu_utc', '<', $now->subDays($auth)),
        "Pengelolaan (> $data hari)" => DB::table('aktivitas')
            ->where('modul', '!=', 'sesi')->where('waktu_utc', '<', $now->subDays($data)),
        'Sesi OHS kedaluwarsa' => DB::table('sesi_ohs')->where('akhir', '<=', $now->timestamp),
    ];

    if (config('session.driver') === 'database') {
        $daftar['Sesi Laravel kedaluwarsa'] = DB::connection(config('session.connection'))
            ->table(config('session.table'))->where('last_activity', '<', $now->subMinutes($menit)->timestamp);
    }

    $this->info($hapus ? 'Pembersihan aktif' : 'Simulasi saja. Tidak ada data yang dihapus.');
    foreach ($daftar as $label => $query) {
        if (! $hapus) {
            $this->line($label.' = '.$query->count());

            continue;
        }

        // Periksa ulang syarat waktu pada DELETE agar sesi yang diperbarui tetap aman.
        $jumlah = 0;
        (clone $query)->select('id')->chunkById(500, function ($rows) use ($query, &$jumlah) {
            $jumlah += (clone $query)->whereIn('id', $rows->pluck('id'))->delete();
        }, 'id');
        $this->line("$label = $jumlah");
    }

    return 0;
})->purpose('Simulasikan atau jalankan pembersihan riwayat dan sesi OHS');

Schedule::command('ohs:bersihkan --jalankan')->hourly()->withoutOverlapping(60)
    ->when(fn () => config('ohs.bersihkan'));
