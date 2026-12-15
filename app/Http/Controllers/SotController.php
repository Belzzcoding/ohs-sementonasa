<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SotController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): View
    {
        $periodeSot = '2026-09';
        $period = Carbon::parse($periodeSot.'-01')->locale('id')->translatedFormat('F Y');

        $actual = [
            '' => 914,
            'A' => 514,
            'B' => 400,
        ];

        // Data pengamat per depatremen
        $departments = [
            'Maintenance' => [
                184, 'A',
            ],

            'Mining & Power Plant' => [
                155, 'B',
            ],

            'Clinker & Cement Production' => [
                131, 'A',
            ],

            'Production Planning & Control' => [
                100, 'B',
            ],

            'Infrastructure' => [
                92, 'A',
            ],

            'Dep. of Project Mngmnt & Maint. Support' => [
                63, 'B',
            ],

            'Sales' => [
                59, 'A',
            ],

            'Departemen belum terdata' => [
                56, 'B',
            ],

            'Department of Human Capital & GRC' => [
                46, 'A',
            ],

            'Communication, Legal & GA' => [
                39, 'B',
            ],

            'Department of Finance & Accounting' => [
                25, 'A',
            ],

            'Market Planning & Development' => [
                18, 'B',
            ],

            'Department of Internal Audit' => [
                14, 'A',
            ],

            'Staff of Pres Dir - BU Non Cement' => [
                1, 'B',
            ],
        ];

        // Distribusi observasi per Workgroup
        $groups = [
            'Tonasa V' => [500, 121, 'A'],
            'Power Plant dan Bahan Baku' => [454, 100, 'B'],
            'Tonasa IV' => [368, 176, 'A'],
            'Packing Plant' => [268, 39, 'B'],
            'Tonasa II/III' => [193, 103, 'A'],
            'Contoh 06' => [98, 22, 'B'],
            'Contoh 07' => [77, 17, 'A'],
            'Contoh 08' => [60, 14, 'B'],
            'Contoh 09' => [47, 12, 'A'],
            'Contoh 10' => [33, 9, 'B'],
            'Contoh 11' => [23, 6, 'A'],
            'Contoh 12' => [14, 3, 'B'],
            'Contoh 13' => [7, 1, 'A'],
        ];

        //Mengambil imput filter
        $loc = (string) $request->string('lokasi');
        $dept = (string) $request->string('departemen');
        $wg = (string) $request->string('workgroup');

        // Validasi lokasi
        if (! isset($actual[$loc])) {
            $loc = '';
        }

        // Filter berdasarkan lokasi
        $matches = fn (array $row): bool =>
            $loc === '' ||
            $row[array_key_last($row)] === $loc;

        $bars = array_filter($departments, $matches);
        $list = array_filter($groups, $matches);

        // Reset departemen yang tidak sesuai lokasi
        if (! isset($bars[$dept])) {
            $dept = '';
        }

        // Reset Workgroup yang tidak sesuai lokasi
        if (! isset($list[$wg])) {
            $wg = '';
        }

        // Filter pengamat
        $observers = $dept
            ? $bars[$dept][0]
            : $actual[$loc];

        if ($dept) {
            $bars = [
                $dept => $bars[$dept],
            ];
        }

        // Filter observasi
        if ($wg) {
            $list = [
                $wg => $list[$wg],
            ];
        }

        // Hitung total observasi
        $safe = array_sum(
            array_column($list, 0)
        );

        $unsafe = array_sum(
            array_column($list, 1)
        );

        $jumlahKaryawan = Karyawan::totalSot($periodeSot, $dept);

        $view = request()->routeIs('kelola.sot.index') ? 'kelola.sot.index' : 'sot.index';

        return view($view, compact(
            'period', 'periodeSot', 'jumlahKaryawan', 'departments', 'groups', 'loc', 'dept', 'wg',
            'bars', 'list', 'observers', 'safe', 'unsafe'
        ));
    }
}
