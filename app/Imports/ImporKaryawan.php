<?php

namespace App\Imports;

use App\Aktivitas;
use App\Models\Karyawan;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ImporKaryawan
{
    private function kunci(string $token): string
    {
        return 'st:'.auth()->id().':'.hash('sha256', session()->getId().$token);
    }

    public function siapkan(string $periode, array $rows): array
    {
        $lama = DB::table('impor_karyawan')->where('periode', $periode)->first();
        if ($lama?->terkunci) {
            $this->gagal('Periode Karyawan terkunci. Pilih bulan lain atau hubungi Admin.');
        }

        $versi = $lama->versi ?? 0;
        if ($versi) {
            Gate::authorize('karyawan.replace');
        }

        $token = (string) Str::uuid();
        $data = Crypt::encrypt(compact('periode', 'versi', 'rows'));
        if (! Cache::put($this->kunci($token), $data, now()->addMinutes(15))) {
            $this->gagal('Pratinjau tidak dapat disimpan. Periksa cache aplikasi.');
        }

        return [
            'token' => $token, 'periode' => $periode, 'lama' => $lama->jumlah ?? null,
            'jumlah' => count($rows), 'departemen' => collect($rows)->countBy('departemen')->sortDesc()->all(),
        ];
    }

    public function batal(string $token): void
    {
        Cache::forget($this->kunci($token));
    }

    public function simpan(string $token, bool $setuju): string
    {
        $data = Cache::pull($this->kunci($token));
        if (! $data) {
            $this->gagal('Pratinjau sudah kedaluwarsa, sudah dipakai, atau berasal dari sesi lain. Unggah ulang file.');
        }
        ['periode' => $periode, 'versi' => $versi, 'rows' => $rows] = Crypt::decrypt($data);
        if ($versi) {
            Gate::authorize('karyawan.replace');
            if (! $setuju) {
                $this->gagal('Penggantian data harus dikonfirmasi. Periksa ulang file.');
            }
        }

        try {
            DB::transaction(function () use ($periode, $versi, $rows) {
                $impor = DB::table('impor_karyawan')->where('periode', $periode);
                $meta = [
                    'versi' => $versi + 1, 'jumlah' => count($rows),
                    'diimpor_oleh' => auth()->id(), 'diimpor_pada' => now(),
                ];

                // Perubahan versi dan seluruh baris periode harus berhasil bersamaan.
                if ($versi === 0) {
                    $impor->insert(['periode' => $periode] + $meta);
                } else {
                    if (! $impor->where('versi', $versi)->where('terkunci', false)->update($meta)) {
                        $this->gagal('Periode terkunci atau data sudah berubah. Buat pratinjau baru setelah periode terbuka.');
                    }
                    Karyawan::where('periode', $periode)->delete();
                }

                foreach (array_chunk($rows, 100) as $batch) {
                    Karyawan::insert(array_map(fn ($row) => ['periode' => $periode] + $row, $batch));
                }

                Aktivitas::impor('karyawan', $periode, $versi + 1, count($rows));
            }, 3);
        } catch (UniqueConstraintViolationException) {
            $this->gagal('Periode atau nomor personel sudah ada. Periksa ulang sebelum mengimpor.');
        }

        return $periode;
    }

    private function gagal(string $pesan): never
    {
        throw ValidationException::withMessages(['impor' => $pesan]);
    }
}
