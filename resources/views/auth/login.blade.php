<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Masuk · Dashboard OHS</title>

    <link rel="icon" type="image/png" href="{{ asset('assets/img/logo-k3.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite('resources/css/app.css')
</head>

<body class="grid min-h-dvh place-items-center bg-linear-to-br from-[#edf3fa] to-[#d6e3f2] p-4 md:p-6 font-[Inter,system-ui,sans-serif] text-slate-900 antialiased">
    <main class="grid w-full max-w-120 overflow-hidden rounded-xl border border-[#bacbe0] bg-white shadow-xl md:min-h-130 md:max-w-240 md:grid-cols-[1.15fr_1fr]" aria-labelledby="login-title">
        {{-- Foto pabrik --}}
        <div class="relative min-h-37.5 bg-slate-900 md:[clip-path:polygon(0_0,100%_0,81%_100%,0_100%)]" aria-hidden="true">
            <img src="{{ asset('assets/img/login-pabrik.png') }}" alt="" class="absolute inset-0 size-full object-cover object-[56%_center]">
            <div class="absolute inset-0 bg-linear-to-b from-slate-900/5 from-50% to-slate-900/85"></div>
        </div>

        {{-- Konten login --}}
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
            <h1 id="login-title"class="my-5 text-[28px] leading-tight font-bold tracking-tight text-slate-900 md:my-6 md:text-4xl">
                Login<br>Dashboard OHS
            </h1>

            {{-- Form login --}}
            <form id="login-form" action="{{ route('login.store') }}" method="POST" autocomplete="off" class="grid gap-4">
                @csrf
                {{-- Username --}}
                <div>
                    <label for="username"class="mb-2 block text-sm font-semibold text-slate-900">
                        Username
                    </label>
                    <input type="text" id="username" name="username" autocomplete="off" autocapitalize="none" spellcheck="false" maxlength="100" required
                        class="w-full rounded-lg border border-slate-500 bg-blue-50 px-3 py-2 text-base text-slate-900 outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-200">
                </div>

                {{-- Password --}}
                <div>
                    <label for="password" class="mb-2 block text-sm font-semibold text-slate-900">
                        Password
                    </label>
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
        </section>
    </main>

    <script src="{{ asset('assets/js/login.js') }}"></script>
</body>

</html>
