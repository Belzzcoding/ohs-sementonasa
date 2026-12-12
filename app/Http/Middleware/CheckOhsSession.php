<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckOhsSession
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $user = $request->user();

        $expiresAt = $request->session()->get(
            'ohs_expires_at',
            0
        );

        // Periksa status akun dan masa berlaku sesi.
        if (! $user->active || now()->timestamp >= $expiresAt) {
            Auth::logout();

            $request->session()->invalidate();

            $request->session()->regenerateToken();

            return to_route('login')->withErrors([
                'login' => 'Sesi berakhir. Silakan masuk kembali.',
            ]);
        }

        $response = $next($request);

        // Mencegah penyimpanan halaman internal dalam cache.
        $response->headers->set(
            'Cache-Control',
            'private, no-store'
        );

        return $response;
    }
}
