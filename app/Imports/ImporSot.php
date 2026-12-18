<?php

namespace App\Imports;

use App\Aktivitas;
use App\TargetSot;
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
            ->first(['versi', 'aktual', 'aman', 'tidak_aman', 'terkunci', 'target_departemen', 'target_perusahaan']);
        if ($lama?->terkunci) {
            $this->gagal('Periode SOT terkunci. Pilih bulan lain atau hubungi Admin.');
        }

        if ($lama) {
            Gate::authorize('sot.replace');
        }
        $versi = $lama->versi ?? 0;
        $token = (string) Str::uuid();
        $temuan = $rincian['']['temuan'] ?? [];
        unset($rincian['']['temuan']);
        if (count($temuan) !== $rincian['']['total']['tidak_aman']) {
            $this->gagal('Jumlah temuan tidak sesuai dengan rekap.');
        }
        $dampak = PencocokanSot::cocokkan($periode, $temuan);
        $target = json_decode($lama?->target_departemen ?? '[]', true, flags: JSON_THROW_ON_ERROR);
        $hilang = array_diff_key($target, $rincian['']['departemen']);
        $tinjau = $dampak['lepas'] > 0 || $hilang !== [];
        $perusahaan = $lama?->target_perusahaan;
        $semua = $rincian[''];

        $ringkas = [
            'periode' => $periode, 'token' => $token, 'lama' => (array) $lama, 'baru' => $semua['total'],
            'aktual' => $semua['departemen'], 'target' => $target, 'tinjau' => $tinjau,
            'dampak' => $dampak, 'hilang' => array_keys($hilang),
            'lokasi' => count($rincian) - 1, 'departemen' => count($semua['departemen']),
            'workgroup' => count($semua['workgroup']), 'jumlahDepartemen' => array_sum($semua['departemen']),
        ];

        $isi = Crypt::encrypt(compact('periode', 'versi', 'rincian', 'temuan', 'target', 'tinjau', 'perusahaan', 'ringkas'));
        if (! Cache::put($this->kunci($token), $isi, now()->addMinutes(15))) {
            $this->gagal('Pratinjau gagal disimpan. Periksa cache aplikasi.');
        }

        return $ringkas;
    }

    public function ringkasan(string $token): ?array
    {
        $isi = Cache::get($this->kunci($token));
        if (! $isi) {
            return null;
        }

        $preview = Crypt::decrypt($isi);
        $versi = DB::table('sot_bulanan')->where('periode', $preview['periode'])->value('versi') ?? 0;
        if ($versi !== $preview['versi']) {
            $this->batal($token);

            return null;
        }
        if ($versi) {
            Gate::authorize('sot.replace');
        }

        return $preview['ringkas'] ?? null;
    }

    public function batal(string $token): void
    {
        Cache::forget($this->kunci($token));
    }

    public function simpan(string $token, bool $setuju, array $input = []): string
    {
        $isi = Cache::get($this->kunci($token));
        if (! $isi) {
            $this->gagal('Pratinjau tidak berlaku lagi. Periksa ulang file Excel.');
        }
        $preview = Crypt::decrypt($isi);
        if (! isset($preview['temuan'])) {
            $this->gagal('Versi pratinjau lama. Periksa ulang file Excel.');
        }
        ['periode' => $periode, 'versi' => $versi, 'rincian' => $rincian, 'temuan' => $temuan] = $preview;
        if ($versi) {
            Gate::authorize('sot.replace');
            if (! $setuju) {
                $this->gagal('Penggantian harus disetujui. Periksa ulang file.');
            }
        }
        try {
            if ($preview['tinjau'] && ! in_array($input['tinjau'] ?? null, ['1', 1], true)) {
                throw ValidationException::withMessages(['tinjau' => 'Tinjau perubahan data manual sebelum menyimpan.']);
            }
            $daftar = TargetSot::daftar($rincian['']['departemen'], $preview['target']);
            $pengaturan = ! $input && ! $preview['target'] && empty($preview['perusahaan'])
                ? [] : TargetSot::baca($input, $daftar);
        } catch (ValidationException $e) {
            session()->flash('pratinjau_sot', $preview['ringkas']);
            throw $e;
        }

        $data = [
            ...$pengaturan,
            ...array_intersect_key($rincian['']['total'], array_flip(['aktual', 'aman', 'tidak_aman'])),
            'rincian' => json_encode($rincian, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'versi' => $versi + 1, 'diimpor_oleh' => auth()->id(), 'diimpor_pada' => now(),
        ];

        try {
            DB::transaction(function () use ($periode, $versi, $data, $temuan) {
                $table = DB::table('sot_bulanan');
                if ($versi === 0) {
                    $table->insert(['periode' => $periode] + $data);
                } elseif (! $table->where(compact('periode', 'versi'))->where('terkunci', false)->update($data)) {
                    $this->gagal('Periode terkunci atau rekap sudah berubah. Buat pratinjau baru setelah periode terbuka.');
                }

                PencocokanSot::ganti($periode, $temuan);
                if (isset($data['target_departemen'])) {
                    Aktivitas::targetSot($periode, count(json_decode($data['target_departemen'], true)), $data['target_perusahaan']);
                }
                Aktivitas::impor('sot', $periode, $versi + 1, $data['aman'] + $data['tidak_aman']);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            $this->gagal('Bulan ini baru saja diimpor. Periksa ulang periode.');
        }

        $this->batal($token);

        return $periode;
    }

    private function gagal(string $pesan): never
    {
        throw ValidationException::withMessages(['impor' => $pesan]);
    }
}
