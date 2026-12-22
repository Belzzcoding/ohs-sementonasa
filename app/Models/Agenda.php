<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

#[Fillable([
    'judul', 'jenis_kegiatan', 'deskripsi', 'mulai_pada', 'selesai_pada',
    'lokasi', 'status', 'alasan_pembatalan', 'dibuat_oleh',
])]
class Agenda extends Model
{
    public const STATUS = [
        'terjadwal' => 'Terjadwal',
        'batal' => 'Dibatalkan',
        'selesai' => 'Selesai',
    ];

    public const JENIS = ['Inspeksi', 'Pelatihan', 'Rapat', 'Simulasi', 'Lainnya'];

    protected $table = 'agenda';

    protected $primaryKey = 'id_agenda';

    protected function casts(): array
    {
        return [
            'mulai_pada' => 'datetime',
            'selesai_pada' => 'datetime',
        ];
    }

    public function scopeMendatang(Builder $query): Builder
    {
        return $query->where('status', 'terjadwal')
            ->where('mulai_pada', '>=', now('UTC'))
            ->orderBy('mulai_pada');
    }

    public function scopeBenturan(
        Builder $query, Carbon $mulai, Carbon $selesai, string $lokasi, ?int $kecualiId = null
    ): Builder {
        return $query->where('status', 'terjadwal')
            ->when($kecualiId, fn ($q) => $q->where('id_agenda', '!=', $kecualiId))
            ->where('lokasi', $lokasi)
            ->where('mulai_pada', '<', $selesai)
            ->where('selesai_pada', '>', $mulai);
    }

    public function bisaDiubah(): bool
    {
        return $this->status === 'terjadwal';
    }

    public function labelStatus(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }
}