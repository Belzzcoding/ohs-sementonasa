<?php

namespace App\Http\Controllers\Auth;

use App\Aktivitas;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class LoginController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        //kasih batas maks login 8x dalam 5 menit
        $key = 'ohs-login:' . $request->ip();

        if(RateLimiter::tooManyAttempts($key, 8)) {
            $seconds = RateLimiter::availableIn($key);

            return to_route('login')->withErrors([
                'login' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        RateLimiter::hit($key, 300); // 5 menit

        // Validasi input login
        $data = $request->validate([
            'username' => ['required', 'string', 'regex:/^[a-zA-Z0-9._@-]{1,100}$/D'],
            'password' => ['required', 'string', 'max:256'],
        ],
        [
            'username.required' => 'Username harus diisi.',
            'username.string' => 'Username harus berupa teks.',
            'username.regex' => 'Username hanya boleh mengandung huruf, angka, titik, garis bawah, tanda hubung, dan @.',
            'password.required' => 'Password harus diisi.',
            'password.string' => 'Password harus berupa teks.',
            'password.max' => 'Panjang password maksimal 256 karakter.',
        ]);

        // Cek kredensial login
        $credentials = [
            'username' => strtolower($data['username']),
            'password' => $data['password'],
            'active' => true,
        ];

        if (! Auth::attempt($credentials)) {
            return to_route('login')->withErrors([
                'login' => 'Username atau password salah!',
            ]);
        }

        // Memperbarui  ID sesi setelah login berhasil
        $request->session()->regenerate();
        $user = $request->user();
        $user->last_login_at = now();
        $user->save();
        $request->session()->put([
            'ohs_expires_at' => now()->addHours(8)->timestamp,
            'ohs_session_version' => $user->session_version,
        ]);

        Aktivitas::sesi($user, true);

        return to_route('dashboard');
    }

    /**
     * Mengakhiri sesi pengguna.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $pelaku = $request->user();
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Aktivitas::sesi($pelaku, false);

        return to_route('login');
    }
}
