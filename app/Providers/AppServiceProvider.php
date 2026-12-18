<?php

namespace App\Providers;

use App\Aktivitas;
use App\Models\Dokumen;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Aktivitas::pantauDokumen(Dokumen::class);

        RateLimiter::for('keamanan-akun', function (Request $request) {
            if ($request->routeIs('pengguna.update') && ! $request->filled('password')) {
                return Limit::none();
            }

            return Limit::perMinutes(5, 6)->by($request->user()->getAuthIdentifier());
        });
    }
}
