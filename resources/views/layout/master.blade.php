<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>@yield('title') · OHS</title>

    <link rel="icon" type="image/png" href="{{ asset('assets/img/logo-k3.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>

<body class="flex min-h-dvh bg-slate-50 text-slate-900 antialiased font-[Inter_Variable,system-ui,sans-serif]">
    {{-- Sidebar desktop --}}
    <aside id="sidebar" class="sticky top-0 hidden h-dvh w-64 shrink-0 xl:block">
        <x-sidebar />
    </aside>

    {{-- Sidebar mobile --}}
    <dialog id="drawer" aria-label="Menu utama" class="fixed inset-y-0 left-0 m-0 h-dvh max-h-none w-64 backdrop:bg-slate-950/50">
        <x-sidebar />
    </dialog>

    {{-- Area utama --}}
    <div class="min-w-0 flex-1">
        {{-- Navbar --}}
        <x-navbar>
            @yield('filters')
        </x-navbar>

        {{-- Konten halaman --}}
        <main class="p-4 sm:p-6 xl:pl-8">
            @yield('content')
        </main>
    </div>
    @stack('scripts')
</body>
</html>
