@extends('layout.app')
@section('title', 'Edit Profil')

@section('page')
@php
    $card = 'min-w-0 rounded-2xl border border-slate-200 bg-white shadow-xs';
    $input = 'mt-2 block w-full min-w-0 rounded-lg border border-slate-300 bg-white px-3 py-2.5 font-normal focus:border-blue-600 focus:outline-2 focus:outline-blue-100';
@endphp
<div class="@container mx-auto max-w-6xl space-y-5 text-sm text-slate-900">
    <x-breadcrumb :items="['Dashboard' => route('dashboard'), 'Edit profil' => null]" />

    <section aria-label="Identitas akun" class="{{ $card }} flex flex-wrap items-center justify-between gap-4 p-5 sm:px-6">
        <div class="flex min-w-0 items-center gap-3">
            <span class="grid size-12 shrink-0 place-items-center rounded-full bg-blue-50 text-blue-700">
                <i data-lucide="circle-user-round" class="size-7"></i>
            </span>
            <div class="min-w-0 wrap-anywhere">
                <h2 class="text-base font-semibold">{{ $user->nama_lengkap }}</h2>
                <p class="mt-1 text-slate-600">{{ $user->username }} · {{ $user->getRoleNames()->join(', ') }}</p>
            </div>
        </div>
        <a class="ohs-btn text-blue-700!" href="{{ route('akun.keamanan') }}">
            <i data-lucide="shield-check" class="size-4"></i>Keamanan akun
        </a>
    </section>

    <div class="grid items-start gap-5 @4xl:grid-cols-2">
        <section class="{{ $card }}" aria-labelledby="judul-nama">
            <h2 id="judul-nama" class="flex items-center gap-2 border-b border-slate-100 p-5 text-lg font-semibold sm:px-6">
                <i data-lucide="user" class="size-5 text-blue-600"></i>Informasi pribadi
            </h2>
            <form action="{{ route('akun.nama') }}" method="post" class="space-y-5 p-5 sm:p-6">
                @csrf
                @method('PATCH')
                <label class="block font-medium">Nama lengkap
                    <input class="{{ $input }}" autocomplete="name" name="nama_lengkap" maxlength="255" required
                        value="{{ is_string(old('nama_lengkap')) ? old('nama_lengkap') : $user->nama_lengkap }}">
                </label>
                @error('nama_lengkap')<p role="alert" class="text-red-700">{{ $message }}</p>@enderror
                <div class="rounded-xl bg-slate-50 p-4">
                    <dl class="grid grid-cols-[auto_minmax(0,1fr)] gap-x-6 gap-y-2 wrap-anywhere">
                        <dt class="text-slate-500">Username</dt><dd class="font-medium">{{ $user->username }}</dd>
                        <dt class="text-slate-500">Jabatan</dt><dd class="font-medium">{{ $user->jabatan ?: 'Belum diisi' }}</dd>
                    </dl>
                    <p class="mt-3 text-xs leading-5 text-slate-600">Hubungi Super Admin untuk mengubah username atau jabatan.</p>
                </div>
                <button class="ohs-btn ohs-primary w-full sm:w-auto">Simpan nama</button>
            </form>
        </section>

        <section class="{{ $card }}" aria-labelledby="judul-email">
            <h2 id="judul-email" class="flex items-center gap-2 border-b border-slate-100 p-5 text-lg font-semibold sm:px-6">
                <svg aria-hidden="true" class="size-5 text-blue-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="2" y="4" width="20" height="16" rx="3"/><path d="m3 6 9 7 9-7"/>
                </svg>Email perusahaan
            </h2>
            <div class="space-y-5 p-5 sm:p-6">
                <div>
                    <p class="text-slate-500">Email aktif</p>
                    <p class="mt-1 font-medium wrap-anywhere">{{ $user->email }}</p>
                    @if ($user->email_verified_at)
                        <p class="mt-1 text-sm font-medium text-emerald-700">Terverifikasi</p>
                    @else
                        <p class="mt-1 text-sm font-medium text-amber-800">Belum terverifikasi</p>
                    @endif
                </div>
                @error('email')<p role="alert" class="text-red-700">{{ $message }}</p>@enderror
                @if ($pending)
                    <div class="rounded-xl bg-blue-50 p-4 leading-6 text-blue-950 wrap-anywhere">
                        Masukkan kode yang kami kirim ke <strong>{{ $pending['email'] }}</strong>.
                        Kode berlaku sampai {{ \Illuminate\Support\Carbon::createFromTimestamp($pending['akhir'], 'Asia/Makassar')->format('H.i.s') }} WITA.
                    </div>
                    <form method="post" action="{{ route('akun.verifikasi') }}" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <label class="block font-medium">Kode verifikasi
                            <input class="{{ $input }} text-center text-xl tracking-[.35em] tabular-nums" name="kode"
                                inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" placeholder="000000" required>
                        </label>
                        @error('kode')<p role="alert" class="text-red-700">{{ $message }}</p>@enderror
                        <button class="ohs-btn ohs-primary w-full sm:w-auto">Verifikasi email</button>
                    </form>
                    <form method="post" action="{{ route('akun.batal') }}">
                        @csrf
                        @method('DELETE')
                        <button class="font-medium text-blue-700 hover:underline">Batalkan atau minta kode baru</button>
                    </form>
                @else
                    <form method="post" action="{{ route('akun.email') }}" class="space-y-4">
                        @csrf
                        <label class="block font-medium">{{ $user->email_verified_at ? 'Email baru' : 'Email untuk diverifikasi' }}
                            <input type="email" name="email" class="{{ $input }}" autocomplete="email" required maxlength="255"
                                value="{{ is_string(old('email')) ? old('email') : ($user->email_verified_at ? '' : $user->email) }}">
                        </label>
                        <label class="block font-medium">Password saat ini
                            <input type="password" name="current_password" class="{{ $input }}" autocomplete="current-password" required maxlength="256">
                        </label>
                        @error('current_password')<p role="alert" class="text-red-700">{{ $message }}</p>@enderror
                        <p class="text-[13px] leading-5 text-slate-600">
                            @unless ($user->email_verified_at)
                                Verifikasi email aktif untuk menggunakan fitur Lupa password. Kamu juga bisa memasukkan alamat baru.
                            @else
                                Email aktif tetap digunakan sampai kamu memverifikasi alamat baru.
                            @endunless
                        </p>
                        <button class="ohs-btn ohs-primary w-full sm:w-auto">Kirim kode verifikasi</button>
                    </form>
                @endif
            </div>
        </section>
    </div>
</div>
@endsection
