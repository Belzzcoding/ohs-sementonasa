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
        $session = $request->session();
        $expiry = $session->get('ohs_expires_at');

        if (! $user->active || $user->session_version !== $session->get('ohs_session_version')
            || ! is_int($expiry) || now()->timestamp >= $expiry) {
            Auth::logout();
            $session->invalidate();
            $session->regenerateToken();
            $message = 'Sesi berakhir. Silakan masuk kembali.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 401)
                : to_route('login')->withErrors(['login' => $message]);
        }

        return $next($request);
    }
}
