@extends('layout.master')
@section('title', 'Dashboard OHS')

@section('content')
{{-- Sidebar --}}
    <aside class="flex items-center justify-between gap-6 bg-slate-900 p-6 text-white md:min-h-dvh md:w-64 md:flex-col md:items-stretch">
        {{-- Brand --}}
        <div class="flex items-center gap-3">
            <img src="{{ asset('assets/img/logo-semen-tonasa.png') }}" alt="Logo Semen Tonasa" class="size-10 object-contain">
            <div>
                <h2 class="text-sm font-bold">
                    PT. SEMEN TONASA
                </h2>
                <p class="text-xs text-slate-300">
                    Occupational Health &amp; Safety
                </p>
            </div>
        </div>

        {{-- Logout --}}
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="w-full cursor-pointer rounded-lg border border-slate-500 px-4 py-2 text-sm font-medium transition hover:bg-slate-700">
                Keluar
            </button>
        </form>
    </aside>

    {{-- Konten utama --}}
    <main class="flex-1 p-6 md:p-10">
        <h1 class="text-2xl font-bold">
            Dashboard Utama Unit OHS
        </h1>
        <p class="mt-2 text-slate-600">
            Selamat datang,
            <span class="font-semibold text-slate-900">
                {{ auth()->user()->nama_lengkap }}
            </span>.
        </p>
    </main>

    <script>
        window.addEventListener("pageshow", (event) => {
            if (event.persisted) {
                window.location.reload();
            }
        });
    </script>
@endsection
