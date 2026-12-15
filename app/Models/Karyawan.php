<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Karyawan extends Model
{
    use HasFactory;

    protected $table = 'karyawan';

    public $timestamps = false;

    public static function ringkasan(?string $periode = null): Collection
    {
        return self::query()
            ->when($periode, fn ($q) => $q->where('periode', $periode))
            ->selectRaw('periode, departemen, COUNT(*) AS jumlah')
            ->groupBy('periode', 'departemen')
            ->orderBy('periode')->orderByDesc('jumlah')->orderBy('departemen')
            ->get()->groupBy('periode')
            ->map(fn ($rows) => $rows->pluck('jumlah', 'departemen'));
    }

    public static function totalSot(string $periode, string $departemen): ?int
    {
        $counts = self::ringkasan($periode)->get($periode);
        if (! $counts) {
            return null;
        }
        if ($departemen === '') {
            return $counts->sum();
        }

        // Nama departemen pada laporan SOT kadang tidak menyertakan awalan.
        $key = fn ($name) => Str::lower(Str::squish(preg_replace('/^(dep(t)?\.?|department)\s+of\s+/i', '', $name)));
        $matches = $counts->filter(fn ($n, $name) => $key($name) === $key($departemen));

        return $matches->isEmpty() ? null : $matches->sum();
    }
}
