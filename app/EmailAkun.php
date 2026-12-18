<?php

namespace App;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

final class EmailAkun
{
    public static function diizinkan(string $email): bool
    {
        $daftar = config('ohs.domain_email', []);
        $domain = strtolower(substr(strrchr($email, '@') ?: '', 1));

        return $domain !== '' && (! $daftar || in_array($domain, $daftar, true));
    }

    public static function kirim(string $tujuan, string $subjek, #[\SensitiveParameter] string $isi, bool $html = false): bool
    {
        $mailer = config('mail.default');
        $driver = config("mail.mailers.$mailer.transport");
        // Mailer log dan fallback ke log dapat menuliskan rahasia ke berkas aplikasi.
        if (! app()->runningUnitTests() && in_array($driver, ['log', 'array', 'failover', 'roundrobin'], true)) {
            Log::warning('Gunakan mailer pengiriman langsung untuk email akun OHS.');

            return false;
        }

        try {
            $alamat = fn ($mail) => $mail->to($tujuan)->subject($subjek);

            return ($html ? Mail::html($isi, $alamat) : Mail::raw($isi, $alamat)) !== null;
        } catch (Throwable $e) {
            Log::warning('Pengiriman email akun OHS gagal.', ['jenis' => $e::class]);

            return false;
        }
    }
}
