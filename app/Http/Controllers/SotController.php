<?php

namespace App\Http\Controllers;

use App\Exports\Pdf;
use App\Models\Karyawan;
use App\TargetSot;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SotController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('sot.index', $this->laporan($request));
    }

    public function ekspor(Request $request): Response
    {
        $request->validate([
            'periode' => ['required', 'date_format:Y-m'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'departemen' => ['nullable', 'string', 'max:255'],
            'workgroup' => ['nullable', 'string', 'max:255'],
        ]);
        $data = DB::transaction(fn () => $this->laporan($request));

        return Pdf::unduh('sot', $data['periodeSot'], $data);
    }

    private function laporan(Request $request): array
    {
        $ringkasan = DB::table('sot_bulanan')->orderByDesc('periode')->get(['periode', 'aktual', 'target_perusahaan'])->keyBy('periode');
        $bulan = $ringkasan->pluck('aktual', 'periode');
        if ($bulan->isEmpty()) {
            abort_if($request->isMethod('POST'), 404);

            return compact('bulan');
        }
        $periodeSot = $this->pilihan($request, 'periode', $bulan->all()) ?: $bulan->keys()->first();
        $tahun = substr($periodeSot, 0, 4);
        $period = Carbon::parse($periodeSot.'-01')->locale('id')->translatedFormat('F Y');
        $rowSot = DB::table('sot_bulanan')->where('periode', $periodeSot)->firstOrFail(['rincian', 'target_departemen']);
        $data = json_decode($rowSot->rincian, true, flags: JSON_THROW_ON_ERROR);
        $target = json_decode($rowSot->target_departemen ?? '[]', true, flags: JSON_THROW_ON_ERROR);
        $data['']['departemen'] = TargetSot::daftar($data['']['departemen'], $target);
        ksort($data, SORT_NATURAL | SORT_FLAG_CASE);
        $loc = $this->pilihan($request, 'lokasi', $data);
        $scope = $data[$loc];
        $dept = $this->pilihan($request, 'departemen', $scope['departemen']);
        $wg = $this->pilihan($request, 'workgroup', $scope['workgroup']);

        $bars = $dept === '' ? $scope['departemen'] : [$dept => $scope['departemen'][$dept]];
        $list = $wg === '' ? $scope['workgroup'] : [$wg => $scope['workgroup'][$wg]];
        arsort($bars);
        uasort($list, fn (array $a, array $b): int => array_sum($b) <=> array_sum($a));
        $observers = $dept === '' ? $scope['total']['aktual'] : $bars[$dept];
        $safe = array_sum(array_column($list, 0));
        $unsafe = array_sum(array_column($list, 1));
        $dokumen = $scope['dokumen'];
        $jumlahKaryawan = Karyawan::totalSot($periodeSot, $dept);

        $filter = [];
        foreach ($data as $lokasi => $row) {
            ksort($row['departemen'], SORT_NATURAL | SORT_FLAG_CASE);
            ksort($row['workgroup'], SORT_NATURAL | SORT_FLAG_CASE);
            $filter[(string) $lokasi] = [
                'departemen' => array_map('strval', array_keys($row['departemen'])),
                'workgroup' => array_map('strval', array_keys($row['workgroup'])),
            ];
        }
        $tren = array_map(fn (int $i) => $ringkasan->get(sprintf('%s-%02d', $tahun, $i)), range(1, 12));
        if ($loc !== '') {
            $target = [];
        }
        $sasaran = $loc !== '' ? null : ($dept === '' ? $ringkasan[$periodeSot]->target_perusahaan : ($target[$dept] ?? null));
        $status = DB::table('temuan_sot')->where('periode', $periodeSot)
            ->when($loc !== '', fn ($q) => $q->where('lokasi', $loc))
            ->when($wg !== '', fn ($q) => $q->where('workgroup', $wg))
            ->selectRaw('workgroup, COUNT(*) AS jumlah, SUM(selesai) AS selesai, MAX(diubah_utc) AS terakhir')
            ->groupBy('workgroup')->get()->keyBy('workgroup');
        $selesai = (int) $status->sum('jumlah') === $unsafe ? (int) $status->sum('selesai') : null;
        $terakhir = $status->max('terakhir');

        return compact('bulan', 'periodeSot', 'tahun', 'period', 'tren', 'loc', 'dept', 'wg',
            'target', 'sasaran', 'status', 'selesai', 'terakhir', 'filter', 'bars', 'list', 'dokumen', 'observers', 'safe', 'unsafe', 'jumlahKaryawan');
    }

    private function pilihan(Request $request, string $key, array $options): string
    {
        $value = $request->input($key);
        if ($request->isMethod('POST') && filled($value) && ! array_key_exists($value, $options)) {
            throw ValidationException::withMessages(['ekspor' => 'Periode atau filter SOT tidak tersedia. Terapkan ulang filter.']);
        }

        return is_string($value) && array_key_exists($value, $options) ? $value : '';
    }
}
