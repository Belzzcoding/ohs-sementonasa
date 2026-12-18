<?php

namespace App\Imports;

use App\Aktivitas;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ImporSot
{
    private function kunci(string $token): string
    {
        return 'sot:'.auth()->id().':'.hash('sha256', session()->getId().$token);
    }

    public function siapkan(string $periode, array $rincian): array
    {
        $lama = DB::table('sot_bulanan')->where('periode', $periode)
            ->first(['versi', 'aktual', 'aman', 'tidak_aman', 'terkunci']);
        if ($lama?->terkunci) {
            $this->gagal('Periode SOT terkunci. Pilih bulan lain atau hubungi Admin.');
        }

        if ($lama) {
            Gate::authorize('sot.replace');
        }
        $versi = $lama->versi ?? 0;
        $token = (string) Str::uuid();
        $isi = Crypt::encrypt(compact('periode', 'versi', 'rincian'));
        if (! Cache::put($this->kunci($token), $isi, now()->addMinutes(15))) {
            $this->gagal('Pratinjau gagal disimpan. Periksa cache aplikasi.');
        }

        $semua = $rincian[''];

        return [
            'periode' => $periode, 'token' => $token, 'lama' => (array) $lama, 'baru' => $semua['total'],
            'lokasi' => count($rincian) - 1, 'departemen' => count($semua['departemen']),
            'workgroup' => count($semua['workgroup']), 'jumlahDepartemen' => array_sum($semua['departemen']),
        ];
    }

    public function batal(string $token): void
    {
        Cache::forget($this->kunci($token));
    }

    public function simpan(string $token, bool $setuju): string
    {
        $isi = Cache::pull($this->kunci($token));
        if (! $isi) {
            $this->gagal('Pratinjau tidak berlaku lagi. Periksa ulang file Excel.');
        }
        ['periode' => $periode, 'versi' => $versi, 'rincian' => $rincian] = Crypt::decrypt($isi);
        if ($versi) {
            Gate::authorize('sot.replace');
            if (! $setuju) {
                $this->gagal('Penggantian harus disetujui. Periksa ulang file.');
            }
        }
        $data = [
            ...array_intersect_key($rincian['']['total'], array_flip(['aktual', 'aman', 'tidak_aman'])),
            'rincian' => json_encode($rincian, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'versi' => $versi + 1, 'diimpor_oleh' => auth()->id(), 'diimpor_pada' => now(),
        ];

        try {
            DB::transaction(function () use ($periode, $versi, $data) {
                $table = DB::table('sot_bulanan');
                if ($versi === 0) {
                    $table->insert(['periode' => $periode] + $data);
                } elseif (! $table->where(compact('periode', 'versi'))->where('terkunci', false)->update($data)) {
                    $this->gagal('Periode terkunci atau rekap sudah berubah. Buat pratinjau baru setelah periode terbuka.');
                }

                Aktivitas::impor('sot', $periode, $versi + 1, $data['aman'] + $data['tidak_aman']);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            $this->gagal('Bulan ini baru saja diimpor. Periksa ulang periode.');
        }

        return $periode;
    }

    private function gagal(string $pesan): never
    {
        throw ValidationException::withMessages(['impor' => $pesan]);
    }
}
