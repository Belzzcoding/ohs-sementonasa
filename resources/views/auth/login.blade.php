@extends('layout.autentikasi')

@section('title', 'Masuk')
@section('judul')
    Login<br>Dashboard OHS
@endsection

@section('form')
    @if (session('pemulihan'))
        <p role="status" class="mb-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-900">{{ session('pemulihan') }}</p>
    @endif
    <form id="login-form" action="{{ route('login.store') }}" method="POST" autocomplete="off" class="grid gap-4">
        @csrf
        {{-- Username --}}
        <div>
            <label for="username" class="mb-2 block text-sm font-semibold text-slate-900">
                Username
            </label>
            <input type="text" id="username" name="username" autocomplete="off" autocapitalize="none" spellcheck="false" maxlength="100" required
                class="w-full rounded-lg border border-slate-500 bg-blue-50 px-3 py-2 text-base text-slate-900 outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-200">
        </div>

        {{-- Password --}}
        <div>
            <div class="mb-2 flex flex-wrap items-center justify-between gap-1 text-sm font-semibold">
                <label for="password">Password</label>
                <a href="{{ route('password.request') }}" class="text-blue-700 hover:underline">Lupa password?</a>
            </div>
            <div class="relative">
                <input type="password" id="password" name="password" autocomplete="off" maxlength="256" required
                    class="w-full rounded-lg border border-slate-500 bg-blue-50 py-2 pr-12 pl-3 text-base text-slate-900 outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-200">
                {{-- Tombol lihat password --}}
                <button type="button" id="login-password-toggle" aria-controls="password" aria-label="Tampilkan password" title="Tampilkan password" hidden class="group absolute inset-y-0 right-0 grid w-11 cursor-pointer place-items-center rounded-lg text-slate-600 transition hover:text-blue-700 focus-visible:outline-blue-600">
                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        class="size-5"
                        aria-hidden="true">
                        <path d="M2 12Q12 -3 22 12Q12 27 2 12Z"/>
                        <circle cx="12" cy="12" r="3"/>
                        <path d="M3 3L21 21" class="hidden group-[.is-visible]:block"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Pesan kesalahan --}}
        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-red-200 bg-red-100 px-3 py-2 text-sm text-red-800">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- Tombol login --}}
        <button type="submit" class="w-full cursor-pointer rounded-lg bg-[#2563eb] px-4 py-3 text-sm font-semibold text-white transition-colors duration-200 hover:bg-blue-700 active:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
            Masuk
        </button>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/login.js') }}"></script>
@endpush
