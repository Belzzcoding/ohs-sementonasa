@extends('layout.autentikasi')

@section('title', 'Lupa password')
@section('judul', 'Lupa password?')

@section('form')
    <form method="post" action="{{ route('password.email') }}" class="grid gap-4">
        @csrf
        @if (session('permintaan'))
            <p role="status" class="rounded-lg bg-blue-50 p-3 text-sm leading-6 text-blue-950">
                Jika akun aktif dan email terverifikasi, kami akan mengirim tautan pemulihan.
                Periksa kotak masuk dan spam. Tunggu setidaknya satu menit sebelum mencoba lagi.
            </p>
        @else
            <p class="text-sm leading-6 text-slate-600">
                Masukkan email perusahaan yang sudah kamu verifikasi di Edit Profil.
                Tautan berlaku {{ config('auth.passwords.users.expire') }} menit.
            </p>
        @endif
        <label class="text-sm font-semibold">Email perusahaan
            <input type="email" name="email" autocomplete="email" maxlength="255" required
                class="mt-2 w-full rounded-lg border border-slate-400 bg-blue-50 px-3 py-2 text-base font-normal outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-200">
        </label>
        @error('email')<p role="alert" class="text-sm text-red-700">{{ $message }}</p>@enderror
        <button class="cursor-pointer rounded-lg bg-[#2563eb] px-4 py-3 text-sm font-semibold text-white transition hover:bg-blue-700">Kirim tautan pemulihan</button>
        <p class="text-sm leading-5 text-slate-600">Belum verifikasi atau kehilangan akses email? Hubungi Super Admin.</p>
        <a class="text-center text-sm font-semibold text-blue-700 hover:underline" href="{{ route('login') }}">Kembali ke login</a>
    </form>
@endsection
