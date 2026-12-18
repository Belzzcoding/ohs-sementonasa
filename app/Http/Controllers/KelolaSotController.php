<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImporBulananRequest;
use App\Imports\ImporSot;
use App\Imports\PembacaSot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class KelolaSotController extends Controller
{
    public function index(Request $request, ImporSot $impor): View|RedirectResponse
    {
        // Permintaan aktivitas sesi dapat menghabiskan flash sebelum redirect selesai.
        $token = $request->query('pratinjau');
        $preview = null;
        if ($token !== null) {
            $preview = is_string($token) && Str::isUuid($token) ? $impor->ringkasan($token) : null;
            if (! $preview) {
                return to_route('kelola.sot.index')->withErrors(['impor' => 'Pratinjau kedaluwarsa atau rekap berubah. Periksa ulang file.']);
            }
        }

        $riwayat = DB::table('sot_bulanan')->orderByDesc('periode')
            ->paginate(12, ['periode', 'versi', 'aktual', 'aman', 'tidak_aman', 'diimpor_pada']);

        $status = DB::table('sot_bulanan')->pluck('terkunci', 'periode');

        return view('kelola.sot.index', [
            'riwayat' => $riwayat, 'status' => $status, 'preview' => $preview,
        ]);
    }

    public function periksa(ImporBulananRequest $request, PembacaSot $pembaca, ImporSot $impor): RedirectResponse
    {
        $data = $request->validated();
        $periode = $data['periode'];
        $preview = $impor->siapkan($periode, $pembaca->baca($data['file'], $periode));

        return to_route('kelola.sot.index', ['periode' => $periode, 'pratinjau' => $preview['token']])
            ->with('pratinjau_sot', $preview);
    }

    public function simpan(Request $request, ImporSot $impor): RedirectResponse
    {
        $data = $request->validate(['token' => ['required', 'uuid']]);
        $periode = $impor->simpan($data['token'], $request->boolean('ganti'),
            $request->only('perusahaan', 'target', 'tambahan', 'tinjau'));

        return to_route('kelola.sot.index', compact('periode'))->with('status', "Rekap SOT $periode berhasil disimpan.");
    }

    public function batal(Request $request, ImporSot $impor): RedirectResponse
    {
        $data = $request->validate(['token' => ['required', 'uuid']]);
        $impor->batal($data['token']);

        return to_route('kelola.sot.index')->with('status', 'Impor SOT dibatalkan.');
    }
}
