<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · OHS</title>
    <link rel="icon" href="{{ asset('assets/img/logo-k3.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body id="ohs" class="flex min-h-dvh bg-slate-50 text-slate-900 font-[Inter_Variable,system-ui,sans-serif]">
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-100 focus:rounded-lg focus:bg-white focus:p-3">Lewati navigasi</a>
    <aside id="sidebar" class="sticky top-0 hidden h-dvh w-64 shrink-0 xl:block">
        <x-sidebar />
    </aside>
    <dialog id="drawer" aria-label="Menu utama"
        class="fixed inset-y-0 left-0 m-0 h-dvh max-h-none w-64 backdrop:bg-slate-950/50">
        <x-sidebar />
    </dialog>
    <div class="min-w-0 flex-1">
        <x-navbar />
        <main id="konten" tabindex="-1" class="p-4 sm:p-6 xl:pl-8">@yield('page')</main>
    </div>
    <x-toast />
    <x-peringatan-sesi />
    @stack('dialogs')
</body>
</html>
