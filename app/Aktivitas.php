<?php

namespace App;

use App\Models\User;
use App\Models\Agenda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Throwable;

final class Aktivitas
{
    public const MODUL = [
        'aktivitas' => 'Riwayat Aktivitas', 'sesi' => 'Sesi', 'pengguna' => 'Pengguna', 'dokumen' => 'Dokumen',
        'kpi' => 'KPI', 'karyawan' => 'Karyawan', 'sot' => 'SOT', 'agenda' => 'Agenda',
    ];

    public const AKSI = [
        'ekspor' => 'Diekspor', 'target' => 'Target pengamat', 'tindak' => 'Tindak lanjut',
        'kunci' => 'Periode dikunci', 'buka' => 'Periode dibuka kembali',
        'gagal' => 'Percobaan login gagal', 'cabut' => 'Sesi dicabut',
        'reset_email' => 'Reset password via email',
        'password' => 'Ganti password', 'sesi_lain' => 'Keluar dari sesi lain',
        'masuk' => 'Masuk', 'keluar' => 'Keluar', 'tambah' => 'Ditambahkan',
        'ubah' => 'Diubah', 'arsip' => 'Diarsipkan', 'pulihkan' => 'Dipulihkan',
        'hapus' => 'Dihapus permanen', 'draf' => 'Draf disimpan', 'terbit' => 'Diterbitkan',
        'impor' => 'Diimpor', 'ganti' => 'Diganti',
        'batal' => 'Dibatalkan', 'selesai' => 'Diselesaikan',
    ];

    private static function catat(string $modul, string $aksi, string $objek, string $ringkasan, ?User $pelaku = null): void
    {
        $pelaku ??= auth()->user();
        if (! $pelaku) {
            return;
        }

        if ($modul === 'sesi') {
            $ringkasan .= ' · '.SesiAkun::perangkat(request()).' · '.(request()->ip() ?? 'IP tidak tersedia');
        }

        DB::table('aktivitas')->insert([
            'waktu_utc' => now('UTC'), 'pelaku_id' => $pelaku->getKey(),
            'username' => $pelaku->username, 'peran' => $pelaku->getRoleNames()->join(', ') ?: 'Tanpa role',
            'modul' => $modul, 'aksi' => $aksi, 'objek' => $objek, 'ringkasan' => $ringkasan,
        ]);
    }

    public static function ekspor(string $modul, string $periode, string $format): void
    {
        self::catat($modul, 'ekspor', $periode, self::MODUL[$modul]." · $format");
    }

    public static function sesi(User $pelaku, string $aksi): void
    {
        // Kegagalan pencatatan tidak boleh menghambat pengguna keluar.
        try {
            $pesan = match ($aksi) {
                'masuk' => 'Login berhasil',
                'gagal' => 'Percobaan masuk ke akun ini gagal',
                'keluar' => 'Keluar melalui menu profil',
                'cabut' => 'Satu sesi lain dicabut',
            };
            self::catat('sesi', $aksi, 'Akun #'.$pelaku->getKey(), $pesan, $pelaku);
        } catch (Throwable $e) {
            report($e);
        }
    }

    public static function pemulihan(User $user): void
    {
        self::catat('sesi', 'reset_email', 'Akun #'.$user->getKey(),
            'Password dipulihkan melalui email dan seluruh sesi lama dicabut', $user);
    }

    public static function keamanan(User $user, bool $gantiPassword): void
    {
        self::catat('sesi', $gantiPassword ? 'password' : 'sesi_lain', 'Akun #'.$user->getKey(),
            $gantiPassword ? 'Password diganti dan sesi lain dicabut' : 'Akses sesi lain dicabut', $user);
    }

    public static function pengguna(User $user, string $aksi, ?string $roleLama = null): void
    {
        $role = $user->getRoleNames()->join(', ') ?: 'Tanpa role';
        $status = $user->active ? 'Aktif' : 'Nonaktif';
        $detail = $roleLama && $roleLama !== $role ? "Role $roleLama → $role" : $role;
        if ($aksi === 'ubah') {
            $kolom = ['nama_lengkap' => 'nama', 'email' => 'email', 'username' => 'username', 'jabatan' => 'jabatan',
                'active' => 'status', 'password' => 'kata sandi', 'email_verified_at' => 'verifikasi email'];
            $diubah = array_intersect_key($kolom, $user->getChanges());
            if (! $diubah && $roleLama === $role) {
                return;
            }
            if ($diubah) {
                $detail .= ' · Diubah pada '.implode(', ', $diubah);
            }
        }
        self::catat('pengguna', $aksi, 'Akun #'.$user->getKey(), "$status · $detail");
    }

    /** @param class-string<Model> $model */
    public static function pantauDokumen(string $model): void
    {
        $model::created(fn (Model $item) => self::dokumen($item, 'tambah'));
        $model::updated(function (Model $item) {
            // restore() juga menjalankan save() sebelum event restored.
            if (! $item->wasChanged($item->getDeletedAtColumn())) {
                self::dokumen($item, 'ubah');
            }
        });
        $model::deleted(fn (Model $item) => self::dokumen($item, $item->isForceDeleting() ? 'hapus' : 'arsip'));
        $model::restored(fn (Model $item) => self::dokumen($item, 'pulihkan'));
    }

    private static function dokumen(Model $item, string $aksi): void
    {
        self::catat('dokumen', $aksi, 'Dokumen #'.$item->getKey(), 'Dokumen '.strtolower(self::AKSI[$aksi]));
    }

    public static function periode(string $modul, string $periode, string $aksi, string $alasan): void
    {
        self::catat($modul, $aksi, $periode, $alasan);
    }

    public static function kpi(string $periode, int $versi, bool $terbit = false): void
    {
        self::catat('kpi', $terbit ? 'terbit' : 'draf', $periode, "KPI bulanan · Versi $versi");
    }

    public static function targetSot(string $periode, int $jumlah, ?int $perusahaan): void
    {
        self::catat('sot', 'target', $periode, "$jumlah target departemen · Target perusahaan ".($perusahaan ?? 'belum diisi'));
    }

    public static function tindakSot(string $periode, int $versi, array $baris, bool $selesai): void
    {
        $status = $selesai ? 'Sudah ditindaklanjuti' : 'Belum ditindaklanjuti';
        self::catat('sot', 'tindak', $periode, "$status · Versi $versi · Baris Excel ".implode(', ', $baris));
    }

    public static function impor(string $modul, string $periode, int $versi, int $jumlah): void
    {
        $unit = $modul === 'sot' ? 'temuan' : 'karyawan';
        $angka = number_format($jumlah, 0, ',', '.');
        self::catat($modul, $versi === 1 ? 'impor' : 'ganti', $periode, "$angka $unit · Versi $versi");
    }

    public static function agenda(Agenda $agenda, string $aksi, ?string $ringkasan = null): void
    {
        $pesan = match ($aksi) {
            'tambah' => 'Agenda ditambahkan',
            'ubah' => 'Agenda diubah',
            'batal' => 'Agenda dibatalkan',
            'selesai' => 'Agenda diselesaikan',
            default => 'Aktivitas agenda',
        };
        $teks = $ringkasan ? "$pesan · $ringkasan" : $pesan;
        self::catat('agenda', $aksi, 'Agenda #'.$agenda->getKey(), $teks);
    }
}
