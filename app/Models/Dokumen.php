<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['judul', 'grup', 'deskripsi', 'url', 'ikon'])]
class Dokumen extends Model
{
    use SoftDeletes;

    protected $table = 'dokumen';
    protected $primaryKey = 'id_dokumen';

    public static function daftarGrup(): array
    {
        return static::query()
            ->distinct()
            ->orderBy('grup')
            ->pluck('grup')
            ->all();
    }

    public static function katalog(): array
    {
        return static::query()
            ->orderBy('id_dokumen')
            ->get()
            ->groupBy('grup')
            ->map(fn ($items) => $items->map(fn ($item) => [
                'title' => $item->judul,
                'desc'  => $item->deskripsi ?? '',
                'url'   => $item->url,
                'icon'  => $item->ikon,
            ])->values())
            ->toArray();
    }
}
