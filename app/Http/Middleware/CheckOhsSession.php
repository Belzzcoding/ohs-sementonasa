<?php

namespace App\Http\Middleware;

use App\SesiAkun;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckOhsSession
{
    public const MAKSIMAL = 8 * 3600;

    public const DIAM = 15 * 60;

    public static function mulai(Request $request): void
    {
        $now = now()->timestamp;
        $request->session()->put([
            'ohs_session_version' => $request->user()->session_version,
            'ohs_expires_at' => $now + self::MAKSIMAL,
            'ohs_idle_at' => $now + self::DIAM,
            // Penanda sinkronisasi tab, terpisah dari ID sesi dan token CSRF.
            'ohs_tab' => bin2hex(random_bytes(16)),
        ]);
        $request->session()->put(SesiAkun::KUNCI, SesiAkun::mulai($request));
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $session = $request->session();
        $maksimal = $session->get('ohs_expires_at');
        $diam = $session->get('ohs_idle_at');
        $now = now()->timestamp;

        // Selalu uji kedua tenggat sebelum menerima aktivitas baru.
        if (! $user->active || $user->session_version !== $session->get('ohs_session_version')
            || ! is_int($maksimal) || ! is_int($diam) || $now >= min($maksimal, $diam)
            || ! SesiAkun::sekarang($request)->exists()) {
            Auth::logout();
            $session->invalidate();
            $session->regenerateToken();
            $message = 'Sesi berakhir. Silakan masuk kembali.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 401)
                : to_route('login')->withErrors(['login' => $message]);
        }

        // Permintaan data latar belakang dan pengecekan waktu tidak memperpanjang sesi.
        $navigasi = $request->header('Sec-Fetch-User') === '?1' && ! $request->prefetch();
        $form = ! $request->isMethodSafe() && ! $request->expectsJson();
        if (! $request->routeIs('akun.sesi') && ($navigasi || $form || $request->routeIs('akun.aktivitas'))) {
            $session->put('ohs_idle_at', $now + self::DIAM);
            SesiAkun::sentuh($request);
        }

        return $next($request);
    }
}
