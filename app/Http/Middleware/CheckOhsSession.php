<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckOhsSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user->active ||
            $user->session_version !== $request->session()->get('ohs_session_version', 0) ||
            now()->timestamp >= $request->session()->get('ohs_expires_at', 0)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('login')->withErrors(['login' => 'Sesi berakhir. Silakan masuk kembali.']);
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
