<?php

namespace App\Http\Controllers;

use App\Imports\ImporSot;
use App\Imports\PembacaSot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KelolaSotController extends Controller
{
    public function index(): View
    {
        $riwayat = DB::table('sot_bulanan')->orderByDesc('periode')
            ->paginate(12, ['periode', 'versi', 'aktual', 'aman', 'tidak_aman', 'diimpor_pada']);

        return view('kelola.sot.index', ['riwayat' => $riwayat, 'preview' => session('pratinjau_sot')]);
    }

    public function periksa(Request $request, PembacaSot $pembaca, ImporSot $impor): RedirectResponse
    {
        $data = $request->validate([
            'periode' => ['required', 'string', 'date_format:Y-m', 'regex:/^20[0-9]{2}-(0[1-9]|1[0-2])$/D'],
            'file' => ['required', 'file', 'extensions:xlsx', 'mimes:xlsx', 'max:5120'],
        ], [
            'periode.*' => 'Pilih bulan dari Januari 2000 sampai Desember 2099.',
            'file.*' => 'Pilih file .xlsx yang valid, maksimal 5 MB.',
        ]);
        $periode = $data['periode'];
        $preview = $impor->siapkan($periode, $pembaca->baca($data['file'], $periode));

        return to_route('kelola.sot.index', compact('periode'))->with('pratinjau_sot', $preview);
    }

    public function simpan(Request $request, ImporSot $impor): RedirectResponse
    {
        $data = $request->validate(['token' => ['required', 'uuid']]);
        $periode = $impor->simpan($data['token'], $request->boolean('ganti'));

        return to_route('kelola.sot.index', compact('periode'))->with('status', "Rekap SOT $periode berhasil disimpan.");
    }

    public function batal(Request $request, ImporSot $impor): RedirectResponse
    {
        $data = $request->validate(['token' => ['required', 'uuid']]);
        $impor->batal($data['token']);

        return to_route('kelola.sot.index')->with('status', 'Impor SOT dibatalkan.');
    }
}
