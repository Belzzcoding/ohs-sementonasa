<?php

namespace App\Http\Controllers;

use App\Aktivitas;
use App\Models\Kpi;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PeriodeController extends Controller
{
    private const TABEL = ['kpi' => 'kpis', 'sot' => 'sot_bulanan', 'karyawan' => 'impor_karyawan'];

    public function index(Request $request): View
    {
        $periode = $request->query('periode', now('Asia/Makassar')->format('Y-m'));
        abort_unless(is_string($periode) && preg_match('/^[1-9]\d{3}-(0[1-9]|1[0-2])$/D', $periode), 404);
        $bulan = CarbonImmutable::parse($periode.'-01', 'Asia/Makassar')->locale('id');
        $data = [
            'kpi' => Kpi::where('periode', $periode)->first(),
            'sot' => DB::table('sot_bulanan')->where('periode', $periode)
                ->first(['aman', 'tidak_aman', 'aktual', 'versi', 'terkunci']),
            'karyawan' => DB::table('impor_karyawan')->where('periode', $periode)
                ->first(['jumlah', 'versi', 'terkunci']),
        ];

        $riwayat = $request->user()->can('aktivitas.view')
            ? DB::table('aktivitas')->where('objek', $periode)->whereIn('aksi', ['kunci', 'buka'])
                ->orderByDesc('waktu_utc')->orderByDesc('id')->limit(5)->get()
            : null;

        return view('kelola.periode', compact('periode', 'bulan', 'data', 'riwayat'));
    }

    public function ubah(Request $request, string $modul, string $periode): RedirectResponse
    {
        abort_unless(isset(self::TABEL[$modul]), 404);
        $data = $request->validate([
            'aksi' => ['required', 'in:kunci,buka'],
            'versi' => ['required', 'integer', 'min:1'],
            'alasan' => ['bail', 'required', 'string', 'min:5', 'max:200', 'regex:/\S/u'],
        ], [
            'alasan.*' => 'Tuliskan alasan dalam 5 sampai 200 karakter.',
            'versi.*' => 'Muat ulang halaman untuk melihat versi terbaru.',
            'aksi.*' => 'Pilih tindakan kunci atau buka kembali.',
        ]);

        $kunci = $data['aksi'] === 'kunci';
        DB::transaction(function () use ($modul, $periode, $data, $kunci) {
            $query = DB::table(self::TABEL[$modul])->where('periode', $periode)
                ->where('versi', $data['versi'])->where('terkunci', ! $kunci);

            if ($modul === 'kpi' && $kunci) {
                $query->whereNotNull('publikasi')->whereNull('draf');
            }

            // Satu UPDATE bersyarat juga membatalkan pratinjau lama saat periode dibuka lagi.
            if ($query->increment('versi', 1, ['terkunci' => $kunci]) !== 1) {
                throw ValidationException::withMessages([
                    'periode' => 'Status atau data sudah berubah, atau periode belum siap. Periksa hasil impor atau terbitkan draf KPI dahulu.',
                ]);
            }

            Aktivitas::periode($modul, $periode, $data['aksi'], $data['alasan']);
        }, 3);

        $nama = Aktivitas::MODUL[$modul];
        $status = $kunci ? 'dikunci' : 'dibuka kembali';

        return to_route('kelola.periode.index', compact('periode'))->with('status', "$nama $periode berhasil $status.");
    }
}
