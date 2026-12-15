<?php

namespace Database\Factories;

use App\Models\Kpi;
use Illuminate\Database\Eloquent\Factories\Factory;

class KpiFactory extends Factory
{
    public const SEPTEMBER = [
        'zfr' => 0, 'ltifr' => 0, 'ltisr' => 0, 'nofa' => 0,
        'sot' => 963, 'target_sot' => 1111, 'mcu' => 3, 'target_mcu' => 3,
        'cam' => 38, 'target_cam' => 38, 'ssd' => 0, 'target_ssd' => 0,
    ];

    public function definition(): array
    {
        return ['periode' => '2026-09', 'draf' => self::SEPTEMBER];
    }

    public function terbit(array $values = []): static
    {
        $input = $values + self::SEPTEMBER;
        $hasil = Kpi::hitung($input);

        return $this->state([
            'draf' => null, 'terbit_at' => now(),
            'publikasi' => ['input' => $input, 'cards' => $hasil['cards'], 'total' => $hasil['total']],
        ]);
    }
}
