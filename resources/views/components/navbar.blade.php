<header class="sticky top-0 z-30 flex min-h-18.5 flex-wrap items-center gap-3 border-b border-slate-200 bg-white px-4 py-3 sm:px-6 xl:pl-8">
    {{-- Tombol hamburger --}}
    <button id="menu" type="button" aria-label="Buka atau tutup sidebar" class="cursor-pointer rounded-xl border border-slate-200 p-2.5 text-slate-900 transition hover:bg-slate-100">
        <i data-lucide="menu" class="size-5"></i>
    </button>

    {{-- Judul halaman dan jam --}}
    <div class="min-w-0 flex-1">
        <h1 class="text-base font-semibold leading-tight text-slate-900 sm:text-xl xl:text-2xl 2xl:text-[26px]">
            @yield('title')
        </h1>
        <time id="clock" class="text-xs text-slate-500 sm:text-[13px]"></time>
    </div>

    {{-- Filter dari masing-masing halaman --}}
    <div class="order-last w-full empty:hidden lg:order-0 lg:w-auto">
        {{ $slot }}
    </div>

    {{-- Dropdown profil --}}
    <details id="profile" class="relative">

        {{-- Tombol profil --}}
        <summary aria-label="Profil" class="flex cursor-pointer list-none items-center gap-1 rounded-xl border border-slate-200 p-2 text-blue-700 transition hover:bg-blue-50">
            <i data-lucide="circle-user-round" class="size-6"></i>
            <i data-lucide="chevron-down" class="size-4"></i>
        </summary>

        {{-- Isi dropdown --}}
        <div class="absolute right-0 top-full z-50 mt-2 w-44 rounded-xl border border-slate-200 bg-white p-1 text-sm shadow-lg">

            {{-- Lihat profil --}}
            <button type="button" data-open="account" class="flex w-full cursor-pointer items-center gap-2 rounded-lg p-3 text-slate-700 transition hover:bg-slate-100">
                <i data-lucide="user" class="size-5"></i>
                Lihat profil
            </button>

            {{-- Logout --}}
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex w-full cursor-pointer items-center gap-2 rounded-lg p-3 text-red-600 transition hover:bg-red-50">
                    <i data-lucide="log-out" class="size-5"></i>
                    Logout
                </button>
            </form>
        </div>
    </details>

    {{-- Modal profil --}}
    <dialog id="account" aria-labelledby="profile-title" class="m-auto w-96 max-w-[92vw] rounded-xl bg-white p-6 text-slate-900 shadow-xl backdrop:bg-slate-950/50">
        <div class="mb-5 flex items-center gap-3">
            <div class="rounded-full bg-blue-50 p-3 text-blue-600">
                <i data-lucide="circle-user-round" class="size-8"></i>
            </div>
            <h2 id="profile-title" class="text-lg font-semibold">
                Profil Saya
            </h2>
        </div>

        <dl class="grid gap-1 text-sm wrap-anywhere">
            <dt class="text-slate-500">
                Nama lengkap
            </dt>
            <dd class="font-medium">
                {{ auth()->user()->nama_lengkap }}
            </dd>
            <dt class="mt-3 text-slate-500">
                Username
            </dt>
            <dd class="font-medium">
                {{ auth()->user()->username }}
            </dd>
            <dt class="mt-3 text-slate-500">
                Email
            </dt>
            <dd class="font-medium">
                {{ auth()->user()->email }}
            </dd>
        </dl>

        <form method="dialog" class="mt-6 flex justify-end">
            <button type="submit" class="cursor-pointer rounded-lg bg-blue-600 px-5 py-2 text-sm font-medium text-white transition hover:bg-blue-700">
                Tutup
            </button>
        </form>
    </dialog>
</header>
