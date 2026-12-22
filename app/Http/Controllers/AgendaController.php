<?php

namespace App\Http\Controllers;

use App\Models\Agenda;
use App\Models\Kpi;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AgendaController extends Controller
{
    public function index(Request $request): View
    {
        $now = now('Asia/Makassar');
        $year = $request->integer('tahun', $now->year);
        $month = $request->integer('bulan', $now->month);
        abort_unless($year >= 1000 && $year <= 9999 && $month >= 1 && $month <= 12, 404);

        $startWita = Carbon::create($year, $month, 1, 0, 0, 0, 'Asia/Makassar');
        $endWita = (clone $startWita)->addMonth();

        $query = Agenda::query()
            ->where('mulai_pada', '>=', $startWita->copy()->utc())
            ->where('mulai_pada', '<', $endWita->copy()->utc())
            ->orderBy('mulai_pada');

        if ($request->filled('jenis')) {
            $query->where('jenis_kegiatan', (string) $request->input('jenis'));
        }
        if ($request->filled('status') && isset(Agenda::STATUS[(string) $request->input('status')])) {
            $query->where('status', (string) $request->input('status'));
        }

        $agenda = $query->get();
        $byDay = $agenda->groupBy(
            fn (Agenda $row) => $row->mulai_pada->timezone('Asia/Makassar')->day
        );

        return view('agenda.index', [
            'agenda' => $agenda,
            'byDay' => $byDay,
            'year' => $year,
            'month' => $month,
            'months' => Kpi::BULAN,
            'daysInMonth' => $startWita->daysInMonth,
            'offset' => $startWita->dayOfWeekIso - 1,
            'jenis' => Agenda::JENIS,
        ]);
    }

    public function show(Agenda $agenda): View
    {
        return view('agenda.show', compact('agenda'));
    }
}