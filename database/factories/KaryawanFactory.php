<?php

namespace Database\Factories;

use App\Models\Karyawan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/** @extends Factory<Karyawan> */
class KaryawanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'periode' => '2026-09', 'pers_no' => fake()->unique()->numerify('########'),
            'nama' => fake()->name(), 'jabatan' => 'Officer',
            'departemen' => 'Dept. of Maintenance', 'tanggal_pensiun' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Karyawan $row) {
            DB::table('impor_karyawan')->insertOrIgnore([
                'periode' => $row->periode, 'versi' => 1, 'jumlah' => 0, 'diimpor_pada' => now(),
            ]);
        })->afterCreating(function (Karyawan $row) {
            DB::table('impor_karyawan')->where('periode', $row->periode)->increment('jumlah');
        });
    }
}
