<?php

namespace App\Http\Controllers\Auth;

use App\Aktivitas;
use App\AturanPassword;
use App\Http\Controllers\Controller;
use App\Http\Middleware\CheckOhsSession;
use App\Models\User;
use App\SesiAkun;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class LoginController extends Controller
{
    private const JENDELA_DETIK = 300;

    private const BATAS_AKUN_IP = 8;

    private const BATAS_IP = 60;

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'regex:/^[a-zA-Z0-9._@-]{1,100}$/D'],
            'password' => ['required', 'string', 'max:256'],
        ], [
            'username.required' => 'Username harus diisi.',
            'username.string' => 'Username harus berupa teks.',
            'username.regex' => 'Gunakan maksimal 100 karakter berupa huruf, angka, titik, garis bawah, @, atau tanda hubung.',
            'password.required' => 'Password harus diisi.',
            'password.string' => 'Password harus berupa teks.',
            'password.max' => 'Panjang password maksimal 256 karakter.',
        ]);

        $username = strtolower($data['username']);
        $akun = 'ohs:login:akun:'.hash('sha256', $username.'|'.$request->ip());
        $jaringan = 'ohs:login:ip:'.hash('sha256', (string) $request->ip());

        foreach ([$jaringan => self::BATAS_IP, $akun => self::BATAS_AKUN_IP] as $key => $limit) {
            if (RateLimiter::tooManyAttempts($key, $limit)) {
                $seconds = max(1, RateLimiter::availableIn($key));

                return to_route('login')->withErrors([
                    'login' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.",
                ]);
            }
        }

        $credentials = ['username' => $username, 'password' => $data['password'], 'active' => true];
        if (! AturanPassword::bisaDiperiksa($data['password']) || ! Auth::attempt($credentials)) {
            RateLimiter::hit($akun, self::JENDELA_DETIK);
            RateLimiter::hit($jaringan, self::JENDELA_DETIK);

            // Hanya catat percobaan yang mengacu ke akun aktif, tanpa menyimpan input bebas.
            $target = User::where('username', $username)->where('active', true)->first();
            if ($target) {
                Aktivitas::sesi($target, 'gagal');
            }

            return to_route('login')->withErrors(['login' => 'Username atau password salah!']);
        }

        // Login satu staf tidak menghapus kegagalan akun lain pada jaringan kantor.
        RateLimiter::clear($akun);
        $request->session()->regenerate();
        $user = $request->user();
        $user->last_login_at = now();
        $user->save();
        CheckOhsSession::mulai($request);

        Aktivitas::sesi($user, 'masuk');

        return to_route('dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $pelaku = $request->user();
        SesiAkun::sekarang($request)->delete();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Aktivitas::sesi($pelaku, 'keluar');

        return to_route('login');
    }
}
