<div class="flex h-full flex-col overflow-y-auto bg-[#0F172A] text-slate-200">
    {{-- Identitas perusahaan --}}
    <a href="{{ route('dashboard') }}" class="flex min-h-18.5 items-center gap-2 border-b border-white/10 px-4">
        <img src="{{ asset('assets/img/logo-semen-tonasa.png') }}" alt="Logo Semen Tonasa" class="size-10 object-contain">
        <div>
            <h2 class="text-sm font-bold text-white">
                PT. SEMEN TONASA
            </h2>
            <p class="text-xs text-slate-200">
                Occupational Health &amp; Safety
            </p>
        </div>
    </a>

    {{-- Daftar menu --}}
    @php
        $menus = [
            [
                'title' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => 'layout-dashboard',
            ],
            [
                'title' => 'Laporan SOT',
                'route' => 'sot',
                'icon' => 'clipboard-check',
            ],
            [
                'title' => 'Dokumen',
                'route' => 'dokumen',
                'icon' => 'folder-open',
            ],
            [
                'title' => 'Karyawan',
                'route' => 'karyawan',
                'icon' => 'users',
            ],
        ];
    @endphp

    {{-- Navigasi --}}
    <nav class="grid gap-1 p-3 text-sm font-medium" aria-label="Navigasi utama">
        @foreach ($menus as $menu)
            @php
                $isActive = request()->routeIs(
                    $menu['route'],
                    $menu['route'] . '.*'
                );

                $isAvailable = Route::has($menu['route']);
            @endphp

            <a
                @if ($isAvailable)
                    href="{{ route($menu['route']) }}"
                @else
                    aria-disabled="true"
                    title="Belum tersedia"
                @endif

                @if ($isActive)
                    aria-current="page"
                @endif

                @class([
                    'flex items-center gap-3 rounded-lg p-3',
                    'transition-colors duration-200',

                    'bg-[#162C5E] text-white font-semibold'
                        => $isActive,

                    'text-slate-200 hover:bg-white/10 hover:text-white'
                        => !$isActive && $isAvailable,

                    'cursor-not-allowed text-slate-300'
                        => !$isAvailable,
                ])
            >

                <i data-lucide="{{ $menu['icon'] }}" class="size-4 shrink-0"></i>

                <span>
                    {{ $menu['title'] }}
                </span>
            </a>
        @endforeach
    </nav>

    {{-- Tombol tutup sidebar mobile --}}
    <form method="dialog" class="px-3 xl:hidden">
        <button type="submit" class="w-full cursor-pointer rounded-lg border border-slate-400 py-2 text-sm text-white transition hover:bg-slate-700">
            Tutup menu
        </button>
    </form>

    {{-- Footer sidebar --}}
    <footer class="mt-auto border-t border-white/10 p-4 text-center text-xs text-slate-200">
        Est. 2026
    </footer>
</div>
