<?php

namespace App\Http\Controllers\Auth;

use App\Aktivitas;
use App\AturanPassword;
use App\EmailAkun;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

use function Illuminate\Support\defer;

class PemulihanController extends Controller
{
    public function kirim(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['bail', 'required', 'string', 'max:255', 'email:rfc'],
        ], [
            'email.required' => 'Masukkan email perusahaan.',
            'email.email' => 'Periksa kembali format alamat email.',
            'email.max' => 'Alamat email maksimal 255 karakter.',
        ]);

        $email = strtolower($data['email']);
        // Jangan bedakan tanggapan berdasarkan keanggotaan, status akun atau hasil SMTP.
        defer(function () use ($email) {
            try {
                RateLimiter::attempt('ohs:pulih:'.hash('sha256', $email), 3,
                    fn () => $this->kirimTautan($email), 600);
            } catch (Throwable $e) {
                Log::warning('Permintaan pemulihan OHS gagal.', ['jenis' => $e::class]);
            }
        });

        return to_route('password.request')->with('permintaan', true);
    }

    private function kirimTautan(string $email): void
    {
        // Bangun alamat dari konfigurasi tepercaya, bukan header Host dari permintaan.
        $asal = rtrim(config('app.url'), '/');
        if (! filter_var($asal, FILTER_VALIDATE_URL) || parse_url($asal, PHP_URL_USER) !== null
            || parse_url($asal, PHP_URL_QUERY) !== null || parse_url($asal, PHP_URL_FRAGMENT) !== null
            || ! in_array(parse_url($asal, PHP_URL_SCHEME), app()->environment('local', 'testing') ? ['https', 'http'] : ['https'], true)) {
            Log::warning('Periksa APP_URL untuk pemulihan akun OHS.');

            return;
        }

        $broker = Password::broker('users');
        $hasil = DB::transaction(function () use ($broker, $email) {
            $user = $this->akun($email);
            if (! $user || $broker->getRepository()->recentlyCreatedToken($user)) {
                return null;
            }

            return [$user, $broker->createToken($user)];
        }, 3);

        if (! $hasil) {
            return;
        }

        [$user, $token] = $hasil;
        $url = $asal.'/reset-password#'.$token;
        $html = view('auth.email-pemulihan', [
            'url' => $url, 'menit' => config('auth.passwords.users.expire'),
        ])->render();

        if (! EmailAkun::kirim($user->email, 'Atur ulang password Dashboard OHS', $html, true)) {
            // Jangan menghapus tautan pengganti jika pengiriman sebelumnya terlambat.
            DB::transaction(function () use ($user, $broker, $token) {
                User::whereKey($user->getKey())->lockForUpdate()->first();
                if ($broker->tokenExists($user, $token)) {
                    $broker->deleteToken($user);
                }
            });
        }
    }

    public function simpan(Request $request): JsonResponse
    {
        // Kembalikan JSON agar nilai token dan password tidak masuk ke old input.
        $validator = validator($request->only('email', 'token', 'password', 'password_confirmation'), [
            'email' => ['required', 'string', 'max:255', 'email:rfc'],
            'token' => ['bail', 'required', 'string', 'regex:/^[0-9a-f]{64}$/D'],
            'password' => ['bail', 'required', ...AturanPassword::baru(), 'confirmed'],
        ], [
            'email.*' => 'Masukkan alamat email yang menerima tautan.',
            'token.*' => 'Buka tautan lengkap dari email pemulihan.',
            'password.required' => 'Masukkan password baru.',
            'password.min' => 'Password baru minimal :min karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }
        $data = $validator->validated();
        $email = strtolower($data['email']);

        // Kunci akun sampai penyimpanan, pencabutan token dan audit selesai.
        $user = DB::transaction(function () use ($data, $email) {
            $user = $this->akun($email);
            if (! $user || ! Password::broker('users')->tokenExists($user, $data['token'])) {
                return null;
            }

            $user->password = Hash::make($data['password']);
            $user->session_version++;
            $user->setRememberToken(Str::random(60));
            $user->save(); // User::updating mencabut token pada transaksi yang sama.
            Aktivitas::pemulihan($user);

            return $user;
        }, 3);

        if (! $user) {
            return response()->json(['message' => 'Email tidak sesuai atau tautan sudah tidak berlaku. Periksa email atau minta tautan baru.'], 422);
        }

        defer(fn () => EmailAkun::kirim($user->email, 'Password Dashboard OHS berhasil direset',
            'Password akun Anda telah direset melalui email. Semua sesi lama dicabut. Jika Anda tidak melakukan ini, segera hubungi Super Admin.'));

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->flash('pemulihan', 'Password berhasil direset. Silakan masuk dengan password baru.');

        return response()->json(['login' => route('login', absolute: false)]);
    }

    private function akun(string $email): ?User
    {
        $user = User::whereRaw('LOWER(email) = ?', [$email])
            ->where('active', true)->whereNotNull('email_verified_at')->lockForUpdate()->first();

        return $user && strtolower($user->email) === $email && EmailAkun::diizinkan($user->email)
            ? $user : null;
    }
}
