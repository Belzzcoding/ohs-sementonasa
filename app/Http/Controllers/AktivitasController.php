<?php

namespace App\Http\Controllers;

use App\Aktivitas;
use App\Exports\Excel;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AktivitasController extends Controller
{
    private const ZONA = 'Asia/Makassar';

    public function __invoke(Request $request): View
    {
        [$query, $filter] = $this->terpilih($request);
        $rows = $query->paginate(20)->appends($filter)
            ->through(function ($row) {
                $row->waktu = CarbonImmutable::parse($row->waktu_utc, 'UTC')->setTimezone(self::ZONA)->locale('id');

                return $row;
            });

        return view('kelola.aktivitas', [
            'rows' => $rows, 'filter' => $filter, 'modul' => Aktivitas::MODUL, 'aksi' => Aktivitas::AKSI,
        ]);
    }

    public function ekspor(Request $request): BinaryFileResponse
    {
        [$query, $filter] = $this->terpilih($request);
        $rentang = ($filter['mulai'] ?? 'awal').'-sd-'.($filter['akhir'] ?? 'terbaru');
        $baris = $query->cursor()->map(fn ($row) => [
            CarbonImmutable::parse($row->waktu_utc, 'UTC')->setTimezone(self::ZONA),
            $row->pelaku_id, $row->username, $row->peran,
            Aktivitas::MODUL[$row->modul] ?? $row->modul,
            Aktivitas::AKSI[$row->aksi] ?? $row->aksi,
            $row->objek, $row->ringkasan,
        ]);

        return Excel::unduh('aktivitas', $rentang, [
            'Waktu (WITA)' => 24, 'ID Akun' => 13, 'Username' => 22, 'Peran' => 20,
            'Modul' => 21, 'Tindakan' => 29, 'Objek' => 24, 'Ringkasan' => 68,
        ], $baris);
    }

    private function terpilih(Request $request): array
    {
        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'modul' => ['nullable', Rule::in(array_keys(Aktivitas::MODUL))],
            'aksi' => ['nullable', Rule::in(array_keys(Aktivitas::AKSI))],
            'mulai' => ['nullable', 'date_format:Y-m-d'],
            'akhir' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('mulai'), 'after_or_equal:mulai')],
        ], [
            'akhir.after_or_equal' => 'Tanggal akhir harus sama atau sesudah tanggal mulai.',
            'mulai.date_format' => 'Tanggal mulai tidak valid.',
            'akhir.date_format' => 'Tanggal akhir tidak valid.',
            'modul.in' => 'Modul tidak tersedia.',
            'aksi.in' => 'Tindakan tidak tersedia.',
            'q.*' => 'Masukkan kata pencarian maksimal 100 karakter.',
        ]);

        $query = DB::table('aktivitas');
        foreach (['modul', 'aksi'] as $key) {
            if (isset($filter[$key])) {
                $query->where($key, $filter[$key]);
            }
        }
        if (isset($filter['mulai'])) {
            $query->where('waktu_utc', '>=', CarbonImmutable::parse($filter['mulai'], self::ZONA)->utc());
        }
        if (isset($filter['akhir'])) {
            $query->where('waktu_utc', '<', CarbonImmutable::parse($filter['akhir'], self::ZONA)->addDay()->utc());
        }
        if (isset($filter['q'])) {
            $text = $filter['q'];
            $like = '%'.strtr($text, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(function ($q) use ($like, $text) {
                $q->whereRaw("username LIKE ? ESCAPE '!'", [$like])
                    ->orWhereRaw("objek LIKE ? ESCAPE '!'", [$like]);
                if (ctype_digit($text)) {
                    $q->orWhere('pelaku_id', $text);
                }
            });
        }

        return [$query->orderByDesc('waktu_utc')->orderByDesc('id'), $filter];
    }
}
