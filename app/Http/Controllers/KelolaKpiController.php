<?php

namespace App\Http\Controllers;

use App\Aktivitas;
use App\Http\Requests\KpiRequest;
use App\Models\Kpi;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KelolaKpiController extends Controller
{
    public function index(Request $request): View
    {
        $year = $request->integer('tahun', now('Asia/Makassar')->year);
        $month = $request->integer('bulan', now('Asia/Makassar')->month);
        abort_unless($year >= 1000 && $year <= 9999 && $month >= 1 && $month <= 12, 404);

        $rows = Kpi::where('periode', 'like', $year.'-%')->get()->keyBy('periode');

        $drafts = $rows->filter(fn (Kpi $row) => $row->draf !== null)
            ->map(fn (Kpi $row) => Kpi::hitung($row->draf));

        return view('kelola.kpi.index', [
            'drafts' => $drafts,
            'year' => $year, 'month' => $month, 'rows' => $rows, 'months' => Kpi::BULAN,
            'target' => Kpi::AMBANG,
        ]);
    }

    public function edit(string $periode): View
    {
        $kpi = Kpi::firstOrNew(['periode' => $periode]);
        $input = $kpi->draf ?? $kpi->publikasi['input'] ?? [];
        [$year, $month] = array_map('intval', explode('-', $periode));

        return view('kelola.kpi.form', [
            'kpi' => $kpi, 'input' => $input, 'hasil' => Kpi::hitung($input),
            'indikator' => Kpi::INDIKATOR, 'target' => Kpi::AMBANG,
            'periode' => $periode, 'judul' => Kpi::BULAN[$month - 1].' '.$year,
            'filter' => ['tahun' => $year, 'bulan' => $month],
        ]);
    }

    public function hitung(KpiRequest $request): array
    {
        return Kpi::hitung($request->angka());
    }

    public function simpan(KpiRequest $request, string $periode): RedirectResponse
    {
        $versi = $request->integer('versi');
        abort_unless($request->user()->can($versi ? 'data.update' : 'data.create'), 403);

        $angka = $request->angka();
        if (! array_filter($angka, fn ($value) => $value !== null)) {
            return back()->withInput()->withErrors(['draf' => 'Isi minimal satu angka sebelum menyimpan draf.']);
        }

        $data = ['draf' => $angka, 'diubah_oleh' => $request->user()->getKey()];

        try {
            DB::transaction(function () use ($periode, $versi, $data) {
                if ($versi === 0) {
                    Kpi::create(['periode' => $periode] + $data);
                    Aktivitas::kpi($periode, 1);

                    return;
                }

                $kpi = $this->kunci($periode, $versi);
                $kpi->versi++;
                $kpi->fill($data)->save();

                Aktivitas::kpi($periode, $kpi->versi);
            });
        } catch (UniqueConstraintViolationException) {
            return to_route('kelola.kpi.edit', $periode)
                ->withErrors(['versi' => 'Periode sudah dibuat. Periksa data terbaru sebelum mengubahnya.']);
        }

        return to_route('kelola.kpi.edit', $periode)->with('status', 'Draf KPI tersimpan.');
    }

    public function terbitkan(Request $request, string $periode): RedirectResponse
    {
        $request->validate(['versi' => ['required', 'integer', 'min:1']]);

        DB::transaction(function () use ($request, $periode) {
            $kpi = $this->kunci($periode, $request->integer('versi'));
            $hasil = Kpi::hitung($kpi->draf ?? []);

            if ($hasil['total'] === null) {
                throw ValidationException::withMessages([
                    'draf' => $hasil['masalah'][0] ?? 'Lengkapi delapan indikator pada draf sebelum menerbitkan.',
                ]);
            }

            // Salin hasil beserta bobot saat ini agar publikasi lama tidak ikut dihitung ulang.
            $kpi->publikasi = ['input' => $kpi->draf, 'cards' => $hasil['cards'], 'total' => $hasil['total']];
            $kpi->draf = null;
            $kpi->terbit_at = Carbon::now();
            $kpi->diterbitkan_oleh = $request->user()->getKey();
            $kpi->versi++;
            $kpi->save();

            Aktivitas::kpi($periode, $kpi->versi, true);
        });

        return to_route('dashboard', ['tahun' => substr($periode, 0, 4), 'bulan' => (int) substr($periode, 5)])
            ->with('status', 'KPI diterbitkan ke Dashboard.');
    }

    private function kunci(string $periode, int $versi): Kpi
    {
        $kpi = Kpi::where('periode', $periode)->lockForUpdate()->firstOrFail();

        if ($kpi->terkunci) {
            throw ValidationException::withMessages(['versi' => 'Periode KPI terkunci. Perubahan tidak disimpan.']);
        }

        if ($kpi->versi !== $versi) {
            throw ValidationException::withMessages([
                'versi' => 'Data bulan ini sudah berubah. Muat ulang dan periksa versi terbaru.',
            ]);
        }

        return $kpi;
    }
}
