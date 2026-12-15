<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SotController extends Controller
{
    public function __invoke(Request $request): View
    {
        $bulan = DB::table('sot_bulanan')->orderByDesc('periode')->pluck('aktual', 'periode');
        if ($bulan->isEmpty()) {
            return view('sot.index', compact('bulan'));
        }
        $periodeSot = $this->pilihan($request, 'periode', $bulan->all()) ?: $bulan->keys()->first();
        $tahun = substr($periodeSot, 0, 4);
        $period = Carbon::parse($periodeSot.'-01')->locale('id')->translatedFormat('F Y');
        $rincian = DB::table('sot_bulanan')->where('periode', $periodeSot)->value('rincian');
        $data = json_decode($rincian, true, flags: JSON_THROW_ON_ERROR);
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
        $tren = array_map(fn (int $i) => $bulan->get(sprintf('%s-%02d', $tahun, $i)), range(1, 12));

        return view('sot.index', compact('bulan', 'periodeSot', 'tahun', 'period', 'tren', 'loc', 'dept', 'wg',
            'filter', 'bars', 'list', 'dokumen', 'observers', 'safe', 'unsafe', 'jumlahKaryawan'));
    }

    private function pilihan(Request $request, string $key, array $options): string
    {
        $value = $request->query($key);

        return is_string($value) && array_key_exists($value, $options) ? $value : '';
    }
}
