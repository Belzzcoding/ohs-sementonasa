@extends('layout.autentikasi')

@section('title', 'Reset password')
@section('judul', 'Atur password baru')

@section('form')
    <noscript>Aktifkan JavaScript dan buka kembali tautan dari email.</noscript>
    <p id="reset-error" role="alert" tabindex="-1" hidden class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-800"></p>
    <form id="reset-password" method="post" action="{{ route('password.update') }}" class="grid gap-4" hidden>
        @csrf
        @php
            $input = 'mt-1.5 w-full rounded-lg border border-slate-400 bg-blue-50 px-3 py-2 text-base font-normal outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-200';
        @endphp
        <label class="text-sm font-semibold">Email anda
            <input type="email" name="email" class="{{ $input }}" required maxlength="255" autocomplete="email">
        </label>
        <label class="text-sm font-semibold">Password baru
            <input type="password" name="password" class="{{ $input }}" autocomplete="new-password" required
                minlength="{{ \App\AturanPassword::MIN }}" maxlength="{{ \App\AturanPassword::MAX_BYTE }}" aria-describedby="aturan">
            <span id="aturan" class="mt-1 block text-xs font-normal text-slate-600">Minimal {{ \App\AturanPassword::MIN }} karakter, maksimal {{ \App\AturanPassword::MAX_BYTE }} byte.</span>
        </label>
        <label class="text-sm font-semibold">Konfirmasi password baru
            <input type="password" name="password_confirmation" class="{{ $input }}" autocomplete="new-password" required maxlength="{{ \App\AturanPassword::MAX_BYTE }}">
        </label>
        <button class="cursor-pointer rounded-lg bg-[#2563eb] px-4 py-3 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:opacity-60">Simpan password baru</button>
    </form>
    <div class="mt-5 flex flex-wrap justify-between gap-3 text-sm font-semibold text-blue-700">
        <a class="hover:underline" href="{{ route('password.request') }}">Minta tautan baru</a>
        <a class="hover:underline" href="{{ route('login') }}">Kembali ke login</a>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/pemulihan.js') }}"></script>
@endpush
