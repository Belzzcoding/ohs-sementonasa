<header class="sticky top-0 z-30 flex min-h-18.5 items-center gap-3 border-b border-slate-200 bg-white px-4 py-3 sm:px-6 xl:pl-8">
    {{-- Tombol hamburger --}}
    <button type="button" id="menu" aria-label="Buka atau tutup sidebar" class="shrink-0 rounded-xl border border-slate-200 bg-white p-2.5 text-slate-900 hover:border-slate-300 hover:bg-slate-100">
        <i data-lucide="menu" class="size-5"></i>
    </button>

    {{-- Judul halaman --}}
    <div class="min-w-0 flex-1">
        <h1 class="text-base font-semibold leading-tight text-slate-900 sm:text-xl xl:text-2xl 2xl:text-[26px]">
            @yield('title')
        </h1>

        {{-- Jam WITA --}}
        <time id="clock" class="text-xs text-slate-500 sm:text-[13px]"></time>
    </div>
    @yield('navbar-action')

    {{-- Dropdown profil --}}
    <details id="profile" class="relative shrink-0">
        {{-- Tombol profil --}}
        <summary aria-label="Profil" class="flex list-none items-center gap-1 rounded-xl border border-slate-200 bg-white p-2 text-blue-700 hover:border-blue-200 hover:bg-blue-50">
            <i data-lucide="circle-user-round" class="size-6"></i>
            <i data-lucide="chevron-down" class="size-4"></i>
        </summary>

        {{-- Isi dropdown --}}
        <div class="absolute right-0 top-full z-50 mt-2 w-48 rounded-xl border border-slate-200 bg-white p-1.5 text-sm shadow-lg shadow-slate-900/10">

            {{-- Lihat profil --}}
            <button type="button" data-open="account" class="flex w-full items-center gap-3 rounded-lg p-3 text-slate-700 hover:bg-blue-50 hover:text-blue-700">
                <i data-lucide="user" class="size-5"></i>
                Lihat profil
            </button>

            {{-- Logout --}}
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex w-full items-center gap-3 rounded-lg p-3 text-red-600 hover:bg-red-50">
                    <i data-lucide="log-out" class="size-5"></i>
                    Logout
                </button>
            </form>
        </div>
    </details>

    {{-- Modal profil --}}
    <dialog id="account" aria-labelledby="profile-title" class="m-auto w-96 max-w-[92vw] rounded-2xl bg-white p-6 text-slate-900 shadow-xl backdrop:bg-slate-950/50">
        {{-- Header modal --}}
        <div class="mb-5 flex items-center gap-3">
            <div class="rounded-full bg-blue-50 p-3 text-blue-600">
                <i data-lucide="circle-user-round" class="size-8"></i>
            </div>

            <h2 id="profile-title" class="text-lg font-semibold">
                Profil Saya
            </h2>
        </div>

        {{-- Informasi akun --}}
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
            <dt class="mt-2 text-slate-500">
                Jabatan
            </dt>
            <dd>{{ auth()->user()->jabatan ?: "–" }}</dd>
            <dt class="mt-2 text-slate-500">
                Role
            </dt>
            <dd>{{ auth()->user()->getRoleNames()->first() ?: "–" }}</dd>
        </dl>

        <a href="{{ route('akun.profil') }}" class="ohs-btn ohs-primary mt-5 w-full justify-center">
            <i data-lucide="user" class="size-4"></i>Edit profil
        </a>

        {{-- Tombol tutup --}}
        <form method="dialog" class="mt-6 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('akun.keamanan') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-blue-700 hover:underline">
                <i data-lucide="shield-check" class="size-4"></i>Keamanan akun
            </a>
            <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-medium text-white hover:bg-blue-700">
                Tutup
            </button>
        </form>
    </dialog>
</header>
