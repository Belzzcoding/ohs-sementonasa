<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function index(Request $request): View
    {
        $months = [
            'Januari',
            'Februari',
            'Maret',
            'April',
            'Mei',
            'Juni',
            'Juli',
            'Agustus',
            'September',
            'Oktober',
            'November',
            'Desember',
        ];

        /*
        |--------------------------------------------------------------------------
        | Data contoh periode 2026

        | Urutan kolom:
        | LTIFR, LTISR, realisasi SOT, target SOT, realisasi MCU, target MCU, realisasi CAM, target CAM.
        */

        $rows = [
            1 => [0.13, 0.53, 1059, 1111, 0, 0, 0, 0],
            2 => [0, 0, 1023, 1106, 0, 0, 0, 0],
            3 => [0, 0, 1008, 1102, 0, 0, 0, 0],
            4 => [0, 0, 1038, 1092, 464, 304, 33, 132],
            5 => [0.11, 0.32, 983, 1087, 355, 375, 36, 126],
            6 => [0, 0, 995, 1079, 149, 287, 25, 91],
            7 => [0, 0, 1036, 1078, 61, 50, 15, 126],
            8 => [0, 0, 1009, 1071, 9, 20, 455, 455],
            9 => [0, 0, 963, 1111, 3, 3, 38, 38],
        ];

        // Nama, deskripsi, ikon, bobot.
        $kpis = [
            [
                'Fatality',
                'Zero Fatality Rate (ZFR)',
                'shield-alert',
                20,
            ],
            [
                'LTIFR',
                'Lost Time Injury Frequency Rate',
                'activity',
                10,
            ],
            [
                'LTISR',
                'Lost Time Injury Severity Rate',
                'gauge',
                10,
            ],
            [
                'NoFA',
                'Number of Fire Accident',
                'flame',
                10,
            ],
            [
                'SOT',
                'Safety Observation Tour',
                'eye',
                20,
            ],
            [
                'MCU',
                'Medical Check Up Completed',
                'stethoscope',
                10,
            ],
            [
                'CAM',
                'Consultation After MCU Completed',
                'messages-square',
                10,
            ],
            [
                'SSD',
                'SHE Self Development',
                'graduation-cap',
                10,
            ],
        ];

        // Default menggunakan bulan data terbaru
        $month = $request->integer('bulan', count($rows));
        abort_unless($month >= 1 && $month <= 12, 404);
        $trend = array_fill(1, 12, null);
        $cards = [];
        $history = [];

        foreach ($rows as $m => $row) {
            [
                $ltifr,
                $ltisr,
                $sot,
                $targetSot,
                $mcu,
                $targetMcu,
                $cam,
                $targetCam
            ] = $row;

            // Realisasi dan target masing-masing KPI
            $values = [
                [0, 0],
                [$ltifr, 0.25],
                [$ltisr, 4.75],
                [0, 0],
                [$sot, $targetSot],
                [$mcu, $targetMcu],
                [$cam, $targetCam],
                [0, 0],
            ];

            $trend[$m] = 0;

            foreach ($kpis as $i => $kpi) {
                [$name, $label, $icon, $weight] = $kpi;
                [$actual, $target] = $values[$i];

                // Perhitungan skor sesuai jenis indikator
                $score = match ($i) {
                    // Fatality dan NoFA
                    0, 3 => $actual == 0 ? 100 : 0,
                    // LTIFR dan LTISR
                    1, 2 => (2 - $actual / $target) * 100,
                    // SOT, MCU, CAM dan SSD
                    default => $target == 0
                        ? 100
                        : $actual / $target * 100,
                };

                // Informasi realisasi
                $info = match ($i) {
                    0, 3 => "$actual kejadian · Target 0 kejadian",
                    1, 2 => str_replace(
                        '.',
                        ',',
                        "$actual · Target ≤ $target"
                    ),
                    default => "$actual dari $target orang",
                };

                // Menghitung skor berbobot
                $trend[$m] += $score * $weight / 100;

                // Menyimpan skor bulan sebelumnya
                $previous = $history[$i] ?? null;

                $history[$i] = $score;

                // Menyiapkan kartu sesuai bulan terpilih
                if ($m === $month) {
                    $cards[] = compact(
                        'name',
                        'label',
                        'icon',
                        'weight',
                        'score',
                        'previous',
                        'info'
                    );
                }
            }
        }

        return view('dashboard', compact(
            'months',
            'month',
            'trend',
            'cards'
        ));
    }
}
