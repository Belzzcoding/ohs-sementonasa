<?php

namespace App\Http\Controllers;

use App\Exports\Pdf;
use App\Models\Kpi;
use App\Models\Agenda;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function ekspor(Request $request): Response
    {
        $periode = $request->validate(['periode' => ['required', 'date_format:Y-m']])['periode'];
        $tahun = substr($periode, 0, 4);
        $terbit = Kpi::whereBetween('periode', [$tahun.'-01', $tahun.'-12'])->whereNotNull('publikasi')
            ->get(['periode', 'publikasi', 'terbit_at'])->keyBy('periode');
        $kpi = $terbit->get($periode);
        abort_unless($kpi, 404);
        $tren = $terbit->map(fn (Kpi $row) => $row->publikasi['total']);

        return Pdf::unduh('kpi', $periode, compact('kpi', 'tren', 'tahun'));
    }

    public function index(Request $request): View
    {
        $terbit = Kpi::whereNotNull('publikasi');
        $years = (clone $terbit)->selectRaw('DISTINCT SUBSTR(periode, 1, 4) AS tahun')
            ->orderByDesc('tahun')->pluck('tahun')->map(fn ($y) => (int) $y);
        $now = now('Asia/Makassar');
        $year = $request->integer('tahun', $years->first() ?? $now->year);
        abort_unless($year >= 1000 && $year <= 9999, 404);
        $years = $years->push($year)->unique()->sortDesc();

        // Desember sebelumnya hanya dipakai sebagai pembanding Januari.
        $rows = $terbit->whereBetween('periode', [($year - 1).'-12', $year.'-12'])
            ->orderBy('periode')->get(['periode', 'publikasi'])->keyBy('periode');

        $trend = array_fill(1, 12, null);
        $latest = $now->month;
        foreach ($rows as $key => $row) {
            if (str_starts_with($key, $year.'-')) {
                $latest = (int) substr($key, 5);
                $trend[$latest] = $row->publikasi['total'];
            }
        }

        $month = $request->integer('bulan', $latest);
        abort_unless($month >= 1 && $month <= 12, 404);
        $current = sprintf('%04d-%02d', $year, $month);
        $before = $month === 1 ? ($year - 1).'-12' : sprintf('%04d-%02d', $year, $month - 1);
        $previous = $rows->get($before)?->publikasi;
        $cards = [];

        // MySQL dapat mengubah urutan kunci objek JSON.
        $published = $rows->get($current)?->publikasi['cards'] ?? [];
        foreach (array_keys(Kpi::INDIKATOR) as $key) {
            if (isset($published[$key])) {
                $cards[] = $published[$key] + ['previous' => $previous['cards'][$key]['score'] ?? null];
            }
        }

        return view('dashboard', [
            'years' => $years, 'year' => $year, 'months' => Kpi::BULAN, 'month' => $month,
            'trend' => $trend, 'cards' => $cards, 'target' => Kpi::AMBANG,
            'previousTotal' => $previous['total'] ?? null,
            'agendaMendatang' => Agenda::mendatang()->take(3)->get(),
        ]);
    }
}
