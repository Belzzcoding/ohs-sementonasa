<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['periode', 'draf', 'diubah_oleh'])]
class Kpi extends Model
{
    use HasFactory;

    public const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    public const AMBANG = 85;

    // Nama, keterangan, ikon, bobot, target. Target null diisi setiap bulan.
    public const INDIKATOR = [
        'zfr' => ['Fatality', 'Zero Fatality Rate', 'shield-alert', 20, 0],
        'ltifr' => ['LTIFR', 'Lost Time Injury Frequency Rate', 'activity', 10, 0.25],
        'ltisr' => ['LTISR', 'Lost Time Injury Severity Rate', 'gauge', 10, 4.75],
        'nofa' => ['NoFA', 'Number of Fire Accident', 'flame', 10, 0],
        'sot' => ['SOT', 'Safety Observation Tour', 'eye', 20, null],
        'mcu' => ['MCU', 'Medical Check Up Completed', 'stethoscope', 10, null],
        'cam' => ['CAM', 'Consultation After MCU Completed', 'messages-square', 10, null],
        'ssd' => ['SSD', 'SHE Self Development', 'graduation-cap', 10, null],
    ];

    protected function casts(): array
    {
        return ['draf' => 'array', 'publikasi' => 'array', 'versi' => 'integer', 'terbit_at' => 'datetime'];
    }

    public static function hitung(array $input): array
    {
        $cards = [];
        $lengkap = 0;
        $total = 0;
        $masalah = [];

        foreach (self::INDIKATOR as $key => [$name, $label, $icon, $weight, $fixed]) {
            $actual = $input[$key] ?? null;
            $target = $fixed ?? $input['target_'.$key] ?? null;
            $score = null;

            if ($actual !== null && $target !== null) {
                if ($fixed === null && $target == 0 && $actual > 0) {
                    $masalah[] = "$name memiliki realisasi positif dengan target nol. Periksa target sebelum menerbitkan.";
                } else {
                    $score = match (true) {
                        $fixed === 0 => $actual == 0 ? 100 : 0,
                        $fixed !== null => max(0, (2 - $actual / $target) * 100),
                        $target == 0 => 100,
                        default => $actual / $target * 100,
                    };
                    $lengkap++;
                    $total += $score * $weight / 100;
                }
            }

            $info = match (true) {
                $fixed === 0 => "$actual kejadian · Target 0 kejadian",
                $fixed !== null => str_replace('.', ',', "$actual · Target ≤ $target"),
                default => "$actual dari $target orang",
            };

            $cards[$key] = compact('name', 'label', 'icon', 'weight', 'actual', 'target', 'score', 'info');
        }

        if ($lengkap !== count(self::INDIKATOR)) {
            $total = null;
        }

        return compact('cards', 'total', 'lengkap', 'masalah');
    }
}
