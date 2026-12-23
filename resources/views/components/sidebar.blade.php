<div class="flex h-full flex-col overflow-y-auto bg-[#0f172a] text-slate-200">
    <div class="flex min-h-18.5 shrink-0 items-center border-b border-white/10 pl-4 pr-1 xl:pr-4">
        <a href="{{ route('dashboard') }}" class="flex flex-1 items-center gap-2">
            <img src="{{ asset('assets/img/logo-semen-tonasa.png') }}" alt="" class="size-10">
            <span class="text-xs"><strong class="block text-sm text-white">PT. SEMEN TONASA</strong>
                Occupational Health &amp; Safety</span>
        </a>
        <form method="dialog" class="xl:hidden">
            <button type="submit" aria-label="Tutup menu" class="grid size-10 place-items-center rounded-lg hover:bg-white/10">
                <i data-lucide="x" class="size-5"></i>
            </button>
        </form>
    </div>
    <nav class="grid gap-1 p-3 text-sm font-medium" aria-label="Navigasi utama">
        <p class="ohs-nav-label">Menu utama</p>
        @foreach (['dashboard' => ['layout-dashboard', 'Dashboard'], 'sot' => ['clipboard-check', 'Laporan SOT'],
                    'dokumen' => ['folder-open', 'Dokumen'], 'karyawan' => ['users', 'Karyawan']] as $key => [$icon, $label])
            <a href="{{ route($key) }}" @if(request()->routeIs($key)) aria-current="page" @endif class="ohs-nav-link">
                <i data-lucide="{{ $icon }}" class="size-4.5"></i>{{ $label }}
            </a>
        @endforeach

        @can('kelola.view')
            <p class="ohs-nav-label mt-3 border-t border-white/10 pt-5!">Pengelolaan</p>
            <details class="ohs-subnav group" @if(request()->routeIs('kelola.*')) open @endif>
                <summary class="ohs-nav-link list-none group-open:text-white">
                    <i data-lucide="database" class="size-4.5"></i>Kelola Data
                    <i data-lucide="chevron-down" class="ml-auto size-4 transition-transform group-open:rotate-180"></i>
                </summary>
                <div class="my-1 ml-5 grid gap-1 border-l border-slate-700 pl-3">
                    @foreach (['kpi' => 'KPI', 'sot' => 'SOT', 'dokumen' => 'Dokumen', 'karyawan' => 'Karyawan', 'agenda' => 'Agenda'] as $key => $label)
                        <a href="{{ route('kelola.'.$key.'.index') }}" class="ohs-nav-link py-2.5!"
                            @if(request()->routeIs('kelola.'.$key.'.*')) aria-current="page" @endif>
                            Data {{ $label }}
                        </a>
                    @endforeach
                    <a href="{{ route('kelola.periode.index') }}" class="ohs-nav-link py-2.5!"
                        @if(request()->routeIs('kelola.periode.*')) aria-current="page" @endif>
                        Manajemen Periode
                    </a>
                </div>
            </details>
        @endcan

        @canany(['pengguna.manage', 'aktivitas.view'])
            <p class="ohs-nav-label mt-3 border-t border-white/10 pt-5!">Pengaturan</p>
            @can('pengguna.manage')
                <a href="{{ route('pengguna.index') }}" class="ohs-nav-link"
                    @if(request()->routeIs('pengguna.*')) aria-current="page" @endif>
                    <i data-lucide="user-cog" class="size-4.5"></i>Manajemen Pengguna
                </a>
            @endcan
            @can('aktivitas.view')
                <a href="{{ route('aktivitas.index') }}" class="ohs-nav-link"
                    @if(request()->routeIs('aktivitas.*')) aria-current="page" @endif>
                    <i data-lucide="history" class="size-4.5"></i>Riwayat Aktivitas
                </a>
            @endcan
        @endcanany

        <p class="ohs-nav-label mt-3 border-t border-white/10 pt-5!">Ekstra</p>
        <a href="{{ route('portal') }}" class="ohs-nav-link"
            @if(request()->routeIs('portal')) aria-current="page" @endif>
            <i data-lucide="external-link" class="size-4.5 shrink-0"></i>Portal Terpadu
        </a>
    </nav>
    <footer class="mt-auto border-t border-white/10 p-4 text-center text-xs">Est. 2026</footer>
</div>
