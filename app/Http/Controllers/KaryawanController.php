<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class KaryawanController extends Controller
{
    public function __invoke(): View
    {
        $roster = app()->environment('local', 'testing')
            ? ['2026-09' => $this->sample()]
            : [];

        if (request()->routeIs('kelola.karyawan.index')) {
            return view('kelola.karyawan.index', compact('roster'));
        }

        $summary = collect($roster)->map(fn ($rows) => collect($rows)->countBy('departemen'));
        if (! request()->user()->can('karyawan.detail')) {
            $roster = [];
        }

        return view('karyawan.index', compact('roster', 'summary'));
    }

    /**
     * Membuat data simulasi karyawan.
     */
    private function sample(): array
    {
        $counts = [
            'Dept. of Maintenance' => 197,
            'Dept. of Mining & Power Plant' => 158,
            'Dept. of Clinker & Cement Production' => 136,
            'Dept. of Production Planning & Control' => 99,
            'Dept. of Infrastructure' => 93,
            'Dept. of Sales' => 85,
            'Dep. of Project Mngmnt & Maint. Support' => 68,
            'Dept. of Communication, Legal & GA' => 51,
        ];

        // Tambahan 16 departemen simulasi.
        $otherCounts = [
            32, 26, 22, 18, 15, 13, 11, 10,
            8, 6, 5, 4, 3, 2, 1, 1,
        ];

        foreach ($otherCounts as $i => $n) {
            $counts[sprintf('Dept. Simulasi %02d', $i + 1)] = $n;
        }

        $jobs = [
            'Spv of Fabrication',
            'Maintenance Officer',
            'Jr Officer',
            'Engineer',
        ];

        $names = [
            'ADI',
            'BAYU',
            'CITRA',
            'DINI',
            'EKO',
            'FAJAR',
        ];

        $rows = [];

        foreach ($counts as $dept => $count) {
            for ($i = 0; $i < $count; $i++) {
                $id = count($rows) + 1;

                $rows[] = [
                    'pers_no' => sprintf('%04d', $id),
                    'nama' => $names[$i % 6].' SIMULASI '.$id,
                    'jabatan' => $jobs[$i % 4],
                    'departemen' => $dept,
                    'tanggal_pensiun' => $i === 0
                        ? null
                        : sprintf(
                            '%04d-%02d-01',
                            2027 + $id % 22,
                            1 + $id % 12
                        ),
                ];
            }
        }

        return $rows;
    }
}
