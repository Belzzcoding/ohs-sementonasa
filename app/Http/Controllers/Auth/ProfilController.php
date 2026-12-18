<?php

namespace App\Http\Controllers\Auth;

use App\Aktivitas;
use App\AturanPassword;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class ProfilController extends Controller
{
    private const PROSES = 'ohs_verifikasi_email';

    private const MENIT = 10;

    public function edit(Request $request): View
    {
        $user = $request->user();
        $pending = $this->menunggu($request);

        return view('auth.profil', compact('user', 'pending'));
    }

    public function nama(Request $request): RedirectResponse
    {
        $this->batasi($request, ['nama_lengkap']);
        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
        ], ['nama_lengkap.required' => 'Masukkan nama lengkap.', 'nama_lengkap.max' => 'Nama maksimal 255 karakter.']);

        DB::transaction(function () use ($request, $data) {
            $user = $this->kunci($request);
            $user->nama_lengkap = $data['nama_lengkap'];
            if ($user->isDirty('nama_lengkap')) {
                $user->save();
                Aktivitas::pengguna($user, 'ubah');
            }
        });

        return to_route('akun.profil')->with('status', 'Nama lengkap tersimpan.');
    }

    public function kirim(Request $request): RedirectResponse
    {
        $this->batasi($request, ['email', 'current_password']);
        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim($request->input('email')))]);
        }
        $user = $request->user();
        $data = $request->validate([
            'email' => ['bail', 'required', 'string', 'email:rfc', 'max:255',
                Rule::notIn([strtolower($user->email)]), Rule::unique('users', 'email')],
            'current_password' => AturanPassword::saatIni(),
        ], [
            'email.required' => 'Masukkan email baru.',
            'email.email' => 'Periksa format alamat email.',
            'email.not_in' => 'Masukkan alamat yang berbeda dari email aktif.',
            'email.unique' => 'Alamat ini tidak dapat digunakan.',
            'current_password.required' => 'Konfirmasi dengan password saat ini.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
        ]);

        $email = $data['email'];
        $domain = config('ohs.domain_email', []);
        if ($domain && ! in_array(substr(strrchr($email, '@'), 1), $domain, true)) {
            return to_route('akun.profil')->withErrors(['email' => 'Gunakan domain email perusahaan yang diizinkan.']);
        }

        $kode = (string) random_int(100000, 999999);
        $menit = self::MENIT;
        $pesan = "Kode perubahan email Dashboard OHS Anda adalah $kode.\n\n".
            "Masukkan kode ini di halaman Edit Profil dalam $menit menit. Jangan bagikan kode kepada siapa pun.\n".
            'Jika Anda tidak meminta perubahan ini, abaikan email ini.';

        if (! $this->kirimPesan($email, 'Kode verifikasi email Unit OHS', $pesan)) {
            return to_route('akun.profil')->withErrors(['email' => 'Kode gagal dikirim. Periksa layanan email atau hubungi pengelola.']);
        }

        // Hanya satu kode berlaku per sesi. Alamat aktif belum diubah.
        $request->session()->put(self::PROSES, [
            'email' => $email, 'lama' => $user->email, 'akun' => $user->getKey(),
            'versi' => $user->session_version, 'akhir' => now()->addMinutes($menit)->timestamp,
            'hash' => hash_hmac('sha256', $kode, config('app.key')),
        ]);

        return to_route('akun.profil')->with('status', "Kode dikirim. Berlaku $menit menit.");
    }

    public function verifikasi(Request $request): RedirectResponse
    {
        $this->batasi($request, ['kode']);
        $pending = $this->menunggu($request);
        if (! $pending) {
            return to_route('akun.profil')->withErrors(['email' => 'Kode tidak berlaku lagi. Minta kode baru.']);
        }

        // Jangan masukkan kode ke old input jika verifikasi gagal.
        $kode = $request->input('kode');
        if (! is_string($kode) || ! preg_match('/^[0-9]{6}$/D', $kode)
            || ! hash_equals($pending['hash'], hash_hmac('sha256', $kode, config('app.key')))) {
            return to_route('akun.profil')->withErrors(['kode' => 'Kode tidak sesuai. Periksa enam angka terakhir yang dikirim.']);
        }

        $request->session()->forget(self::PROSES);
        try {
            DB::transaction(function () use ($request, $pending) {
                $user = $this->kunci($request);
                if ($user->email !== $pending['lama'] || $pending['akhir'] <= now()->timestamp) {
                    throw ValidationException::withMessages(['email' => 'Permintaan sudah berubah atau kedaluwarsa. Minta kode baru.']);
                }
                $user->email = $pending['email'];
                $user->save();
                DB::table('password_reset_tokens')->whereIn('email', [$pending['lama'], $user->email])->delete();
                Aktivitas::pengguna($user, 'ubah');
            });
        } catch (UniqueConstraintViolationException) {
            return to_route('akun.profil')->withErrors(['email' => 'Alamat ini sudah digunakan. Pilih alamat lain.']);
        }

        $terkirim = $this->kirimPesan($pending['lama'], 'Email akun Unit OHS telah berubah',
            'Email akun Dashboard OHS telah diubah. Segera hubungi Super Admin jika Anda tidak melakukan perubahan ini.');

        return to_route('akun.profil')->with('status', $terkirim
            ? 'Email baru terverifikasi dan sudah aktif.'
            : 'Email baru aktif. Pemberitahuan ke alamat lama gagal dikirim.');
    }

    public function batal(Request $request): RedirectResponse
    {
        $request->session()->forget(self::PROSES);

        return to_route('akun.profil')->with('status', 'Permintaan perubahan email dibatalkan.');
    }

    private function menunggu(Request $request): ?array
    {
        $data = $request->session()->get(self::PROSES);
        $user = $request->user();
        if ($data && $data['akhir'] > now()->timestamp && $data['akun'] === $user->getKey()
            && $data['versi'] === $user->session_version && $data['lama'] === $user->email) {
            return $data;
        }
        $request->session()->forget(self::PROSES);

        return null;
    }

    private function kunci(Request $request): User
    {
        $user = User::lockForUpdate()->findOrFail($request->user()->getKey());
        abort_unless($user->active && $user->session_version === $request->session()->get('ohs_session_version'), 403);

        return $user;
    }

    private function batasi(Request $request, array $kolom): void
    {
        abort_if(count($request->except(['_method', '_token', ...$kolom])) > 0, 403);
    }

    private function kirimPesan(string $tujuan, string $subjek, string $isi): bool
    {
        $mailer = config('mail.default');
        if (in_array(config("mail.mailers.$mailer.transport"), ['log', 'array'], true) && ! app()->runningUnitTests()) {
            return false;
        }

        try {
            return Mail::raw($isi, fn ($mail) => $mail->to($tujuan)->subject($subjek)) !== null;
        } catch (Throwable $e) {
            Log::warning('Pengiriman email profil OHS gagal.', ['jenis' => $e::class]);

            return false;
        }
    }
}
