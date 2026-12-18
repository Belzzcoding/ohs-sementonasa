@extends('layout.app')
@section('title', 'Keamanan Akun')

@section('page')
@php
    $user = auth()->user();
    $batas = \Illuminate\Support\Carbon::createFromTimestamp(session('ohs_expires_at'), 'Asia/Makassar')
        ->locale('id')->translatedFormat('j M Y, H.i');
    $input = 'mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 font-normal focus:border-blue-600 focus:outline-2 focus:outline-blue-100';
    $card = 'min-w-0 rounded-2xl border border-slate-200 bg-white shadow-xs';
@endphp

<div class="@container mx-auto max-w-6xl space-y-5 text-sm">
    <x-breadcrumb :items="['Dashboard' => route('dashboard'), 'Keamanan akun' => null]" />

    <section class="{{ $card }} flex flex-wrap items-center justify-between gap-4 px-5 py-4 sm:px-6" aria-label="Akun aktif">
        <div class="flex min-w-0 items-center gap-3">
            <span class="grid size-11 shrink-0 place-items-center rounded-full bg-blue-50 text-blue-700">
                <i data-lucide="circle-user-round" class="size-6"></i>
            </span>
            <div class="min-w-0 wrap-anywhere">
                <h2 class="text-base font-semibold">{{ $user->nama_lengkap }}</h2>
                <p class="mt-0.5 text-slate-600">{{ $user->username }} · {{ $user->getRoleNames()->join(', ') }}</p>
            </div>
        </div>
        <div class="text-[13px]">
            <p class="text-slate-500">Batas maksimal sejak login</p>
            <p class="mt-0.5 font-semibold">{{ $batas }} WITA</p>
            <p class="mt-1 text-slate-500">Sesi berakhir lebih awal setelah 15 menit tanpa aktivitas.</p>
        </div>
    </section>

    <div class="grid items-start gap-5 @4xl:grid-cols-[1.2fr_1fr]">
        <section class="{{ $card }}" aria-labelledby="ubah-title">
            <header class="border-b border-slate-100 p-5 sm:px-6">
                <h2 id="ubah-title" class="flex items-center gap-2 text-lg font-semibold">
                    <i data-lucide="shield-check" class="size-5 text-blue-600"></i>Ganti password
                </h2>
                <p class="mt-1.5 leading-5 text-slate-600">Setelah password diganti, kamu tetap masuk di sini. Sesi lain akan berakhir.</p>
            </header>
            <form action="{{ route('akun.password') }}" method="POST" class="space-y-4 p-5 sm:p-6">
                @csrf
                @method('PUT')
                @if ($errors->ubah->any())
                    <ul role="alert" class="space-y-1 rounded-lg bg-red-50 p-3 text-red-800">
                        @foreach ($errors->ubah->all() as $message)<li>{{ $message }}</li>@endforeach
                    </ul>
                @endif
                <label class="block font-medium">Password saat ini
                    <input name="current_password" type="password" class="{{ $input }}" autocomplete="current-password" maxlength="256" required>
                </label>
                <label class="block font-medium">Password baru
                    <input name="password" type="password" class="{{ $input }}" autocomplete="new-password" aria-describedby="syarat"
                        minlength="{{ \App\AturanPassword::MIN }}" maxlength="72" required>
                    <span id="syarat" class="mt-1.5 block text-xs font-normal leading-5 text-slate-500">
                        Minimal {{ \App\AturanPassword::MIN }} karakter, maksimal {{ \App\AturanPassword::MAX_BYTE }} byte. Beberapa simbol menggunakan lebih dari satu byte.
                    </span>
                </label>
                <label class="block font-medium">Konfirmasi password baru
                    <input name="password_confirmation" type="password" class="{{ $input }}" autocomplete="new-password" maxlength="72" required>
                </label>
                <button class="ohs-btn ohs-primary mt-1 w-full sm:w-auto" type="submit">Simpan password baru</button>
            </form>
        </section>

        <section class="{{ $card }}" aria-labelledby="sesi-title">
            <header class="border-b border-slate-100 p-5 sm:px-6">
                <h2 id="sesi-title" class="flex items-center gap-2 text-lg font-semibold">
                    <i data-lucide="log-out" class="size-5 text-blue-600"></i>Sesi lain
                </h2>
                <p class="mt-1.5 leading-5 text-slate-600">Gunakan ini jika kamu lupa logout di perangkat lain. Sesi lain akan diminta login saat mengakses aplikasi kembali.</p>
            </header>
            <form action="{{ route('akun.sesi-lain') }}" method="POST" class="space-y-4 p-5 sm:p-6">
                @csrf
                @method('DELETE')
                @error('current_password', 'sesi')
                    <p role="alert" class="rounded-lg bg-red-50 p-3 text-red-800">{{ $message }}</p>
                @enderror
                <label class="block font-medium">Password saat ini
                    <input name="current_password" type="password" class="{{ $input }}" autocomplete="current-password" maxlength="256" required>
                </label>
                <button class="ohs-btn w-full text-blue-700! sm:w-auto" type="submit">Keluar dari sesi lain</button>
                <p class="flex gap-2 text-xs leading-5 text-slate-500">
                    <i data-lucide="info" class="mt-0.5 size-4 shrink-0"></i>
                    <span>Tab yang memakai sesi ini tetap masuk. Untuk keluar di sini, pilih Logout di menu profil.</span>
                </p>
            </form>
        </section>
    </div>
</div>
@endsection
