<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="referrer" content="no-referrer">
    <title>@yield('title') · Dashboard OHS</title>

    <link rel="icon" type="image/png" href="{{ asset('assets/img/logo-k3.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="grid min-h-dvh place-items-center bg-linear-to-br from-[#edf3fa] to-[#d6e3f2] p-4 md:p-6 font-sans text-slate-900 antialiased">
    <main class="grid w-full max-w-120 overflow-hidden rounded-xl border border-[#bacbe0] bg-white shadow-xl md:min-h-130 md:max-w-240 md:grid-cols-[1.15fr_1fr]" aria-labelledby="login-title">
        {{-- Foto pabrik --}}
        <div class="relative min-h-37.5 bg-slate-900 md:[clip-path:polygon(0_0,100%_0,81%_100%,0_100%)]" aria-hidden="true">
            <img src="{{ asset('assets/img/login-pabrik.png') }}" alt="" class="absolute inset-0 size-full object-cover object-[56%_center]">
            <div class="absolute inset-0 bg-linear-to-b from-slate-900/5 from-50% to-slate-900/85"></div>
        </div>

        {{-- Konten autentikasi --}}
        <section class="my-auto p-6 md:p-8 lg:p-12">
            {{-- Identitas perusahaan --}}
            <div class="flex items-center gap-2">
                <img src="{{ asset('assets/img/logo-semen-tonasa.png') }}" alt="Logo Semen Tonasa" class="size-9 object-contain md:size-11">
                <img src="{{ asset('assets/img/logo-k3.png') }}" alt="Logo K3" class="size-9 object-contain md:size-11">
                <div class="ml-1">
                    <p class="font-semibold text-slate-900">
                        PT. Semen Tonasa
                    </p>
                    <p class="text-sm font-medium text-slate-600">
                        Unit Occupational Health &amp; Safety
                    </p>
                </div>
            </div>

            {{-- Judul --}}
            <h1 id="login-title" class="my-5 text-[28px] leading-tight font-bold tracking-tight text-slate-900 md:my-6 md:text-4xl">
                @yield('judul')
            </h1>

            @yield('form')
        </section>
    </main>

    @stack('scripts')
</body>

</html>
