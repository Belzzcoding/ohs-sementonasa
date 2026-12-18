<?php

namespace App\Imports;

use Illuminate\Support\Facades\DB;

final class PencocokanSot
{
    public static function cocokkan(string $periode, array &$temuan): array
    {
        $lama = DB::table('temuan_sot')->where('periode', $periode)
            ->get(['sidik', 'selesai', 'diubah_oleh', 'diubah_utc'])->groupBy('sidik');
        $jumlah = array_count_values(array_column($temuan, 'sidik'));
        $cocok = $selesai = 0;
        foreach ($temuan as $i => $row) {
            $key = $row['sidik'];
            $asal = $lama->get($key);
            $status = null;
            // Jika ada kembaran di salah satu file, petugas harus menilai ulang.
            if ($jumlah[$key] === 1 && $asal?->count() === 1) {
                $status = $asal->first();
                $cocok++;
                $selesai += (int) $status->selesai;
            }
            $temuan[$i] += [
                'periode' => $periode, 'selesai' => (bool) $status?->selesai,
                'diubah_oleh' => $status?->diubah_oleh, 'diubah_utc' => $status?->diubah_utc,
            ];
        }

        $hilang = $lama->flatten(1)->sum('selesai') - $selesai;
        $baru = count($temuan) - $cocok;
        $lepas = $lama->sum(fn ($grup) => $grup->count()) - $cocok;

        return compact('cocok', 'selesai', 'hilang', 'baru', 'lepas');
    }

    public static function ganti(string $periode, array $temuan): void
    {
        DB::table('temuan_sot')->where('periode', $periode)->delete();
        foreach (array_chunk($temuan, 60) as $batch) {
            DB::table('temuan_sot')->insert($batch);
        }
    }
}
