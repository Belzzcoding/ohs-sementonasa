<?php

namespace App;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class SesiAkun
{
    public const KUNCI = 'ohs_perangkat';

    public static function perangkat(Request $request): string
    {
        $ua = strtolower(substr((string) $request->userAgent(), 0, 512));
        $browser = match (true) {
            Str::contains($ua, ['edg/', 'edgios/', 'edga/']) => 'Edge',
            str_contains($ua, 'opr/') => 'Opera',
            Str::contains($ua, ['firefox/', 'fxios/']) => 'Firefox',
            Str::contains($ua, ['chrome/', 'crios/']) => 'Chrome',
            str_contains($ua, 'safari/') => 'Safari',
            default => 'Browser lain',
        };
        $os = match (true) {
            str_contains($ua, 'android') => 'Android',
            Str::contains($ua, ['iphone', 'ipad']) => 'iOS',
            str_contains($ua, 'windows') => 'Windows',
            str_contains($ua, 'macintosh') => 'macOS',
            str_contains($ua, 'linux') => 'Linux',
            default => 'Sistem lain',
        };

        return "$browser · $os";
    }

    public static function mulai(Request $request): string
    {
        $id = (string) Str::uuid();
        $now = now()->timestamp;
        DB::table('sesi_ohs')->insert([
            'id' => $id, 'user_id' => $request->user()->getKey(),
            'versi' => $request->user()->session_version,
            'ip' => $request->ip(), 'perangkat' => self::perangkat($request),
            'mulai' => $now, 'terakhir' => $now,
            'akhir' => min(session('ohs_idle_at'), session('ohs_expires_at')),
        ]);

        return $id;
    }

    public static function aktif(User $user): Builder
    {
        return DB::table('sesi_ohs')->where('user_id', $user->getKey())
            ->where('versi', $user->session_version)->where('akhir', '>', now()->timestamp);
    }

    public static function sekarang(Request $request): Builder
    {
        return self::aktif($request->user())->where('id', $request->session()->get(self::KUNCI));
    }

    public static function sentuh(Request $request): void
    {
        // UPDATE saja agar tab yang terlambat tidak menghidupkan sesi yang dicabut.
        $now = now()->timestamp;
        self::sekarang($request)->where('terakhir', '<', $now)->update([
            'terakhir' => $now, 'akhir' => min(session('ohs_idle_at'), session('ohs_expires_at')),
        ]);
    }
}
