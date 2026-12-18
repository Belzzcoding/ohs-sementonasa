<?php

namespace App\Http\Controllers\Auth;

use App\Aktivitas;
use App\AturanPassword;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class KeamananController extends Controller
{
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
