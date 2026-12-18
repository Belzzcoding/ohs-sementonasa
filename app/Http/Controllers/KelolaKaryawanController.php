<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImporBulananRequest;
use App\Imports\ImporKaryawan;
use App\Imports\PembacaKaryawan;
use App\Models\Karyawan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KelolaKaryawanController extends Controller
{
    public function index(Request $request): View
    {
        $periods = DB::table('impor_karyawan')->orderByDesc('periode')->get(['periode', 'jumlah', 'terkunci'])->keyBy('periode');
        $preview = session('pratinjau_st');
        $period = $preview['periode'] ?? (string) $request->string('periode');
        if (! $preview && ! $periods->has($period)) {
            $period = $periods->first()?->periode;
        }
        $current = $periods->get($period);
        $departments = $current ? Karyawan::ringkasan($period)->get($period, collect()) : collect();

        return view('kelola.karyawan.index', compact('periods', 'period', 'current', 'departments', 'preview'));
    }

    public function periksa(ImporBulananRequest $request, PembacaKaryawan $reader, ImporKaryawan $impor): RedirectResponse
    {
        $data = $request->validated();
        $periode = $data['periode'];
        $preview = $impor->siapkan($periode, $reader->baca($data['file']));

        return to_route('kelola.karyawan.index', compact('periode'))->with('pratinjau_st', $preview);
    }

    public function simpan(Request $request, ImporKaryawan $impor): RedirectResponse
    {
        $data = $request->validate(['token' => ['required', 'uuid']]);
        $periode = $impor->simpan($data['token'], $request->boolean('ganti'));

        return to_route('kelola.karyawan.index', compact('periode'))->with('status', 'Data karyawan berhasil diimpor.');
    }

    public function batal(Request $request, ImporKaryawan $impor): RedirectResponse
    {
        $data = $request->validate(['token' => ['required', 'uuid']]);
        $impor->batal($data['token']);

        return to_route('kelola.karyawan.index')->with('status', 'Impor dibatalkan.');
    }
}
