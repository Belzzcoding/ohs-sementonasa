<?php

namespace App\Http\Controllers\Auth;

use App\Aktivitas;
use App\AturanPassword;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\SesiAkun;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class KeamananController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $id = $request->session()->get(SesiAkun::KUNCI);
        $perangkat = SesiAkun::aktif($user)->orderByDesc('terakhir')->get()
            ->sortByDesc(fn ($row) => $row->id === $id);
        $riwayat = DB::table('aktivitas')->where('pelaku_id', $user->getKey())
            ->where('modul', 'sesi')->where('waktu_utc', '>=', now('UTC')->subDays(config('ohs.hari_auth')))
            ->orderByDesc('waktu_utc')->orderByDesc('id')
            ->simplePaginate(10, ['aksi', 'ringkasan', 'waktu_utc'])->fragment('riwayat');

        return view('auth.keamanan', compact('perangkat', 'riwayat', 'id'));
    }

    public function cabut(Request $request, string $perangkat): RedirectResponse
    {
        $request->validateWithBag('cabut', ['current_password' => AturanPassword::saatIni()], [
            'current_password.required' => 'Masukkan password saat ini.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
        ]);

        $id = $request->session()->get(SesiAkun::KUNCI);
        // Kecualikan sesi saat ini di query agar perbedaan kapitalisasi UUID juga aman.
        $hapus = SesiAkun::aktif($request->user())->where('id', '!=', $id)
            ->where('id', $perangkat)->delete();
        abort_unless($hapus === 1, 404);
        Aktivitas::sesi($request->user(), 'cabut');

        return to_route('akun.keamanan')->with('status', 'Sesi yang dipilih sudah dicabut.');
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('ubah', [
            'current_password' => AturanPassword::saatIni(),
            'password' => ['bail', 'required', ...AturanPassword::baru(), 'confirmed', 'different:current_password'],
        ], [
            'current_password.required' => 'Masukkan password saat ini.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.required' => 'Masukkan password baru.',
            'password.min' => 'Password baru minimal :min karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.different' => 'Pilih password yang berbeda dari password saat ini.',
        ]);

        $this->perbaruiSesi($request, Hash::make($data['password']));

        return to_route('akun.keamanan')->with('status', 'Password diganti. Sesi lain telah dicabut.');
    }

    public function keluarLain(Request $request): RedirectResponse
    {
        $request->validateWithBag('sesi', [
            'current_password' => AturanPassword::saatIni(),
        ], [
            'current_password.required' => 'Masukkan password saat ini.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
        ]);

        $this->perbaruiSesi($request);

        return to_route('akun.keamanan')->with('status', 'Sesi lain telah dicabut. Kamu tetap masuk di sini.');
    }

    private function perbaruiSesi(Request $request, ?string $hash = null): void
    {
        $session = $request->session();
        $user = DB::transaction(function () use ($request, $session, $hash) {
            $user = User::lockForUpdate()->findOrFail($request->user()->getKey());

            // Batalkan bila akun berubah saat password sedang diperiksa.
            abort_unless($user->active && $user->session_version === $session->get('ohs_session_version')
                && now()->timestamp < $session->get('ohs_expires_at'), 403);

            if ($hash !== null) {
                $user->password = $hash;
            }
            // Jika sesi ini sudah dicabut dari perangkat lain, batalkan perubahan.
            $id = $session->get(SesiAkun::KUNCI);
            $aktif = SesiAkun::aktif($user)->where('id', $id);
            abort_unless($aktif->update(['versi' => $user->session_version + 1]) === 1, 403);
            DB::table('sesi_ohs')->where('user_id', $user->getKey())->where('id', '!=', $id)->delete();
            $user->session_version++;
            $user->save();
            Aktivitas::keamanan($user, $hash !== null);

            return $user;
        }, 3);

        // Rotasi ID dan token CSRF tanpa memperpanjang batas delapan jam.
        $session->regenerate(true);
        $session->put('ohs_session_version', $user->session_version);
        auth()->setUser($user);
    }

    public function waktu(Request $request): array
    {
        return [
            'sekarang' => now()->timestamp,
            'diam' => $request->session()->get('ohs_idle_at'),
            'maksimal' => $request->session()->get('ohs_expires_at'),
            'tab' => $request->session()->get('ohs_tab'),
        ];
    }
}
