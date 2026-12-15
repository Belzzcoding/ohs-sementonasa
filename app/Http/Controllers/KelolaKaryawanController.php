<?php

namespace App\Http\Controllers;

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
        $periods = DB::table('impor_karyawan')->orderByDesc('periode')->get()->keyBy('periode');
        $preview = session('pratinjau_st');
        $period = $preview['periode'] ?? (string) $request->string('periode');
        if (! $preview && ! $periods->has($period)) {
            $period = $periods->keys()->first();
        }
        $current = $periods->get($period);
        $departments = $current ? Karyawan::ringkasan($period)->get($period, collect()) : collect();

        return view('kelola.karyawan.index', compact('periods', 'period', 'current', 'departments', 'preview'));
    }

    public function periksa(Request $request, PembacaKaryawan $reader, ImporKaryawan $impor): RedirectResponse
    {
        $data = $request->validate([
            'periode' => ['required', 'date_format:Y-m', 'regex:/^20[0-9]{2}-(0[1-9]|1[0-2])$/D'],
            'file' => ['required', 'file', 'extensions:xlsx', 'mimes:xlsx', 'max:5120'],
        ], [
            'periode.*' => 'Pilih periode dari Januari 2000 sampai Desember 2099.',
            'file.*' => 'Pilih file Excel .xlsx yang valid, maksimal 5 MB.',
        ]);

        $preview = $impor->siapkan($data['periode'], $reader->baca($data['file']));

        return to_route('kelola.karyawan.index', ['periode' => $data['periode']])->with('pratinjau_st', $preview);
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
