<?php

namespace App\Http\Controllers;

use App\Aktivitas;
use App\TargetSot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PengelolaanSotController extends Controller
{
    public function target(string $periode): View
    {
        $bulan = DB::table('sot_bulanan')->where('periode', $periode)->firstOrFail();
        [$aktual, $target] = $this->daftar($bulan);

        return view('kelola.sot.target', compact('bulan', 'aktual', 'target'));
    }

    private function daftar(object $bulan): array
    {
        return [
            json_decode($bulan->rincian, true, flags: JSON_THROW_ON_ERROR)['']['departemen'],
            json_decode($bulan->target_departemen ?? '[]', true, flags: JSON_THROW_ON_ERROR),
        ];
    }

    public function simpanTarget(Request $request, string $periode): RedirectResponse
    {
        $request->validate(['versi' => ['required', 'integer', 'min:1']]);
        DB::transaction(function () use ($request, $periode) {
            $bulan = $this->periksa($periode, $request->integer('versi'));
            $daftar = TargetSot::daftar(...$this->daftar($bulan));
            $data = TargetSot::baca($request->all(), $daftar);
            DB::table('sot_bulanan')->where('periode', $periode)->increment('versi', 1, $data);
            Aktivitas::targetSot($periode, count(json_decode($data['target_departemen'], true)), $data['target_perusahaan']);
        }, 3);

        return to_route('kelola.sot.target', $periode)->with('status', 'Target pengamat berhasil disimpan.');
    }

    public function temuan(Request $request, string $periode): View
    {
        $bulan = DB::table('sot_bulanan')->where('periode', $periode)
            ->firstOrFail(['periode', 'versi', 'terkunci', 'tidak_aman']);
        foreach (['departemen', 'lokasi', 'workgroup', 'dokumen', 'status'] as $kolom) {
            $nilai = $request->query($kolom);
            abort_if($nilai !== null && (! is_string($nilai) || mb_strlen($nilai) > 255), 400);
        }
        $semua = DB::table('temuan_sot')->where('periode', $periode);
        $jumlah = (clone $semua)->count();
        $selesai = (clone $semua)->where('selesai', true)->count();
        $query = clone $semua;
        $opsi = [];
        foreach (['departemen', 'lokasi', 'workgroup'] as $kolom) {
            $opsi[$kolom] = (clone $semua)->distinct()->orderBy($kolom)->pluck($kolom);
            if ($request->filled($kolom)) {
                $query->where($kolom, $request->string($kolom)->toString());
            }
        }
        if (in_array($request->query('status'), ['0', '1'], true)) {
            $query->where('selesai', $request->integer('status'));
        }
        if ($request->filled('dokumen')) {
            $query->where('dokumen', 'like', '%'.$request->string('dokumen')->limit(255, '')->toString().'%');
        }
        $temuan = $query->leftJoin('users', 'users.id_user', '=', 'temuan_sot.diubah_oleh')
            ->orderBy('temuan_sot.baris')->paginate(25, ['temuan_sot.*', 'users.nama_lengkap'])->withQueryString();

        return view('kelola.sot.temuan', compact('bulan', 'temuan', 'opsi', 'jumlah', 'selesai'));
    }

    public function simpanStatus(Request $request, string $periode): RedirectResponse
    {
        $data = $request->validate([
            'versi' => ['required', 'integer', 'min:1'],
            'pilih' => ['required', 'array', 'min:1', 'max:25'],
            'pilih.*' => ['integer', 'min:1', 'distinct'],
            'selesai' => ['required', 'boolean'],
        ], ['pilih.*' => 'Pilih 1 sampai 25 temuan pada halaman ini.', 'selesai.*' => 'Pilih status baru.']);
        $selesai = $request->boolean('selesai');

        $n = DB::transaction(function () use ($periode, $data, $selesai) {
            $bulan = $this->periksa($periode, (int) $data['versi']);
            $tabel = DB::table('temuan_sot')->where('periode', $periode);
            $pilih = (clone $tabel)->whereIn('id', $data['pilih']);
            $rows = (clone $pilih)->get(['id', 'baris', 'selesai']);
            if ($rows->count() !== count($data['pilih']) || $tabel->count() !== $bulan->tidak_aman) {
                throw ValidationException::withMessages(['pilih' => 'Periksa periode dan kelengkapan data temuan.']);
            }

            $perubahan = $rows->filter(fn ($row) => (bool) $row->selesai !== $selesai);
            if ($perubahan->isNotEmpty()) {
                DB::table('sot_bulanan')->where('periode', $periode)->increment('versi');
                $pilih->where('selesai', ! $selesai)->update([
                    'selesai' => $selesai, 'diubah_oleh' => auth()->id(), 'diubah_utc' => now('UTC'),
                ]);
                Aktivitas::tindakSot($periode, $bulan->versi, $perubahan->pluck('baris')->all(), $selesai);
            }

            return $perubahan->count();
        }, 3);

        return back()->with('status', $n ? "Status $n temuan diperbarui." : 'Semua pilihan sudah memiliki status tersebut.');
    }

    private function periksa(string $periode, int $versi): object
    {
        $bulan = DB::table('sot_bulanan')->where('periode', $periode)->lockForUpdate()->firstOrFail();
        if ($bulan->terkunci || $bulan->versi !== $versi) {
            throw ValidationException::withMessages(['versi' => 'Periode terkunci atau data telah berubah. Muat ulang halaman sebelum mengubah data.']);
        }

        return $bulan;
    }
}
