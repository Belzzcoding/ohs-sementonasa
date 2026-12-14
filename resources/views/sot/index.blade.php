@extends('layout.master')
@section('title', 'Laporan SOT')

@section('content')
    @php
        // Format angka Indonesia
        $n = fn($value) => number_format(
            $value,
            0,
            ',',
            '.'
        );

        // Format persentase
        $pct = fn($value, $sum) => $sum
            ? number_format(
                100 * $value / $sum,
                1,
                ',',
                '.'
            ) . '%'
            : '–';

        // Total observasi
        $total = $safe + $unsafe;

        // Persentase aman dan tidak aman
        $a = $pct($safe, $total);
        $b = $pct($unsafe, $total);

        // Konfigurasi kartu KPI
        $cards = [
            [
                'users',
                'Total Karyawan',
                ($dept ?: 'Semua departemen')
                    . ($loc ? ' · Semua lokasi' : ''),
                $dept ? '–' : '1.064',
                $dept ? '' : 'orang',
                $dept
                    ? 'Data karyawan per departemen belum tersedia'
                    : "Data karyawan $period",
            ],
            [
                'clipboard-list',
                'Total Observasi',
                'Aman + tidak aman',
                $n($total),
                'temuan',
                "Aman $a · Tidak aman $b",
            ],
            [
                'shield-check',
                'Observasi Aman',
                'Perilaku dan kondisi aman',
                $n($safe),
                'temuan',
                "$a dari total observasi",
            ],
            [
                'triangle-alert',
                'Observasi Tidak Aman',
                'Perlu tindak lanjut',
                $n($unsafe),
                'temuan',
                'Tindak lanjut belum tersedia',
            ],
            [
                'target',
                'Realisasi Pengamat',
                'Aktual terhadap target',
                '–',
                '',
                "$observers pengamat · Target belum tersedia",
            ],
        ];
    @endphp

    <div id="sot" class="@container space-y-6 text-[13px] text-slate-500">
        {{-- FILTER LAPORAN SOT --}}
        <details open class="sot-panel">
            <summary class="text-lg font-semibold text-slate-900 sm:list-none">
                Filter Laporan SOT
            </summary>

            <form id="sot-filter" action="{{ route('sot') }}" method="GET" class="mt-4 grid items-end gap-3 sm:grid-cols-2 @5xl:grid-cols-[repeat(4,minmax(0,1fr))_auto]">
                {{-- Periode bulan --}}
                <label>
                    Periode Bulan
                    <select name="periode">
                        <option value="2026-09">
                            {{ $period }}
                        </option>
                    </select>
                </label>

                {{-- Departemen --}}
                <label>
                    Departemen
                    <select name="departemen">
                        <option value="">
                            Semua departemen
                        </option>

                        @foreach ($departments as $name => $row)
                            <option value="{{ $name }}" data-loc="{{ last($row) }}" @selected($name === $dept)>
                                {{ $name }}
                            </option>
                        @endforeach
                    </select>
                </label>

                {{-- Workgroup --}}
                <label>
                    Workgroup
                    <select name="workgroup">
                        <option value="">
                            Semua Workgroup
                        </option>

                        @foreach ($groups as $name => $row)
                            <option value="{{ $name }}" data-loc="{{ last($row) }}" @selected($name === $wg)>
                                {{ $name }}
                            </option>
                        @endforeach
                    </select>
                </label>

                {{-- Lokasi --}}
                <label>
                    Lokasi
                    <select name="lokasi">
                        <option value="">
                            Semua lokasi
                        </option>

                        @foreach (['A', 'B'] as $code)
                            <option value="{{ $code }}" @selected($code === $loc)>
                                Lokasi {{ $code }} (contoh)
                            </option>
                        @endforeach
                    </select>
                </label>

                {{-- Tombol aksi --}}
                <div class="flex items-center gap-2">
                    <a href="{{ route('sot') }}" class="rounded-lg border border-slate-400 px-3 py-2 text-slate-600 transition hover:bg-slate-100">
                        Reset
                    </a>

                    <button type="submit" class="rounded-lg bg-blue-600 px-3 py-2 font-semibold whitespace-nowrap text-white hover:bg-blue-700">
                        Terapkan Filter
                    </button>
                </div>
            </form>

            {{-- Informasi filter aktif --}}
            <p class="mt-3 text-slate-500">
                {{ $loc
                    ? "Lokasi $loc (contoh)"
                    : 'Semua lokasi' }}
                · Pengamat:
                {{ $dept ?: 'semua departemen' }}
                · Observasi:
                {{ $wg ?: 'semua Workgroup' }}
            </p>
        </details>

        {{-- SECTION RINGKASAN LAPORAN SOT --}}
        <section>
            {{-- Judul --}}
            <div
                class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h2>
                    Ringkasan Laporan SOT
                </h2>
                <p>
                    Data contoh · Periode:
                    <strong class="text-slate-900">
                        {{ $period }}
                    </strong>
                </p>
            </div>

            {{-- Kartu KPI --}}
            <div class="grid gap-4 @lg:grid-cols-2 @3xl:grid-cols-3 @6xl:grid-cols-5">
                @foreach ($cards as $card)
                    @php
                        [
                            $icon,
                            $title,
                            $sub,
                            $value,
                            $unit,
                            $note
                        ] = $card;
                    @endphp

                    <article class="sot-panel flexflex-col gap-2 p-4!">
                        {{-- Ikon dan judul --}}
                        <div class="flex items-center gap-3">
                            <span class="shrink-0 rounded-lg bg-blue-50 p-2 text-blue-600">
                                <i data-lucide="{{ $icon }}" class="size-5"></i>
                            </span>
                            <div>
                                <h3 class="text-sm font-semibold text-slate-900">
                                    {{ $title }}
                                </h3>
                                <p class="text-xs">
                                    {{ $sub }}
                                </p>
                            </div>
                        </div>

                        {{-- Nilai utama --}}
                        <div
                            @class([
                                'mt-auto text-[34px] leading-tight font-bold',
                                'text-red-600'
                                    => $icon === 'triangle-alert',
                                'text-slate-900'
                                    => $icon !== 'triangle-alert',
                            ])>{{ $value }}
                            <span class="ml-1 text-lg font-semibold text-slate-500">{{ $unit }}</span>
                        </div>

                        {{-- Keterangan --}}
                        <p class="text-xs text-slate-500">
                            {{ $note }}
                        </p>
                    </article>
                @endforeach
            </div>
        </section>

        {{--  SECTION PENGAMAT VS TARGET PER DEPARTEMEN --}}
        <section class="sot-panel">
            {{-- Header grafik --}}
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2>
                        Pengamat vs Target per Departemen
                    </h2>
                    <p>
                        {{ $period }} · {{ count($bars) }} departemen · target min. 85%
                    </p>
                </div>

                {{-- Legenda --}}
                <div class="flex flex-wrap items-center gap-3 text-xs">
                    <span class="inline-flex items-center gap-1">
                        <span class="size-3 rounded-sm border border-slate-300 bg-slate-200"></span>
                        Target
                    </span>

                    <span class="inline-flex items-center gap-1">
                        <span class="size-3 rounded-sm bg-blue-600"></span>
                        Aktual
                    </span>

                    <span class="inline-flex items-center gap-1">
                        <span class="size-3 rounded-sm bg-amber-600"></span>
                        Persentase
                    </span>

                    <span class="hidden items-center gap-1 sm:inline-flex">
                        <span class="w-5 border-t border-dashed border-red-600"></span>
                        Target min. 85%
                    </span>
                </div>
            </div>

            {{-- Grafik Chart.js --}}
            <div class="relative my-4 h-85">
                <canvas id="sot-chart" data-bars="{{ json_encode($bars) }}" role="img" aria-label="Pengamat per departemen. Rincian tersedia pada kartu di bawah."></canvas>
            </div>

            {{-- Informasi target --}}
            <p class="text-xs">
                Target jumlah pengamat per departemen belum tersedia.
                <span class="hidden sm:inline">
                    Garis merah putus-putus menunjukkan batas minimum realisasi.
                </span>
            </p>

            {{-- Kartu departemen --}}
            <div id="departments" class="mt-4 grid grid-cols-2 gap-2 border-t border-slate-200 pt-4 sm:grid-cols-[repeat(auto-fill,minmax(125px,1fr))]">
                @foreach ($bars as $name => $row)
                    @php
                    $count = $row[0];
                    @endphp
                    <button type="button" data-open="dept-{{ $loop->index }}"
                        @if ($loop->iteration > 8)
                            data-extra
                        @endif
                        class="flex flex-col gap-2 rounded-lg border border-slate-200 bg-slate-50 p-2.5 text-left text-xs hover:border-blue-400 hover:bg-blue-50">
                        <span>
                            {{ $name }}
                        </span>
                        <strong class="text-xl text-slate-900">
                            –
                        </strong>
                        <span>
                            {{ $count }} / – orang
                        </span>
                    </button>

                    {{-- Modal departemen --}}
                    <dialog id="dept-{{ $loop->index }}" aria-label="{{ $name }}">
                        <h2>
                            {{ $name }}
                        </h2>
                        <p class="mt-1 text-slate-500">
                            {{ $period }}
                        </p>

                        <div class="mt-4 rounded-lg bg-slate-50 p-4">
                            <p class="text-xs text-slate-500">
                                Jumlah pengamat
                            </p>
                            <p class="text-3xl font-bold">
                                {{ $count }}
                            </p>
                            <p class="mt-1 text-xs text-slate-500">
                                Target belum tersedia
                            </p>
                        </div>

                        <h3 class="mt-4 font-semibold">
                            Nomor Dokumen Tidak Aman
                        </h3>
                        <p class="text-slate-500">
                            Nomor dokumen belum tersedia.
                        </p>

                        <form method="dialog">
                            <button type="submit">
                                Tutup
                            </button>
                        </form>
                    </dialog>
                @endforeach
            </div>

            {{-- Tampilkan seluruh departemen pada mobile --}}
            @if (count($bars) > 8)
                <button type="button" class="more sm:hidden" aria-expanded="false" aria-controls="departments">
                    Tampilkan semua departemen
                    ({{ count($bars) }})
                </button>
            @endif
        </section>

        {{-- DISTRIBUSI OBSERVASI DAN RASIO --}}
        <div class="grid items-start gap-4 @4xl:grid-cols-[2fr_1fr]">
            {{-- KOLOM KIRI --}}
            <section class="sot-panel">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2>
                        Distribusi Observasi per Workgroup
                    </h2>
                    <span>
                        {{ $period }} · {{ count($list) }} Workgroup
                    </span>
                </div>

                {{-- Daftar Workgroup --}}
                <div id="workgroups" class="mt-3 grid gap-3">
                    @foreach ($list as $name => $row)
                        @php
                            $s = $row[0];
                            $u = $row[1];
                            $sum = $s + $u;
                            $percentage = 100 * $s / max(1, $sum);
                        @endphp

                        {{-- Baris Workgroup --}}
                        <button type="button" data-open="wg-{{ $loop->index }}"
                            @if ($loop->iteration > 5)
                                data-extra
                            @endif
                            class="grid gap-2 rounded-lg p-2.5 text-left hover:bg-slate-50">

                            {{-- Header --}}
                            <span class="flex flex-wrap items-center justify-between gap-2">
                                <strong class="text-sm text-slate-900">
                                    {{ $name }}
                                </strong>
                                <span>
                                    {{ $n($sum) }} observasi
                                </span>
                                <span class="text-xs font-medium text-blue-600">
                                    Detail
                                </span>
                                <i data-lucide="chevron-right" class="size-4"></i>
                            </span>

                            {{-- Progress bar --}}
                            <span class="h-2.5 overflow-hidden rounded-full bg-red-600">
                                <span class="block h-full bg-blue-600 transition-all duration-300" style="width: {{ $percentage }}%"></span>
                            </span>

                            {{-- Informasi observasi --}}
                            <span class="flex flex-wrap gap-x-3 text-xs">
                                <span>
                                    <b class="text-blue-600">●</b>
                                    Aman:
                                    {{ $n($s) }}
                                    ({{ $pct($s, $sum) }})
                                </span>

                                <span>
                                    <b class="text-red-600">●</b>
                                    Tidak aman:
                                    {{ $n($u) }}
                                    ({{ $pct($u, $sum) }})
                                </span>
                            </span>
                        </button>

                        {{-- Modal detail Workgroup --}}
                        <dialog id="wg-{{ $loop->index }}" aria-label="{{ $name }}">
                            <h2>
                                {{ $name }}
                            </h2>
                            <p class="mt-1 text-slate-500">
                                {{ $period }} · {{ $n($sum) }} observasi
                            </p>

                            <div class="mt-4 grid grid-cols-2 gap-3">
                                <div class="rounded-lg bg-blue-50 p-3">
                                    <p class="text-xs text-blue-700">
                                        Aman
                                    </p>
                                    <strong class="text-2xl text-blue-700">
                                        {{ $n($s) }}
                                    </strong>
                                    <p class="text-xs text-blue-600">
                                        {{ $pct($s, $sum) }}
                                    </p>

                                </div>

                                <div class="rounded-lg bg-red-50 p-3">
                                    <p class="text-xs text-red-700">
                                        Tidak aman
                                    </p>
                                    <strong class="text-2xl text-red-700">
                                        {{ $n($u) }}
                                    </strong>
                                    <p class="text-xs text-red-600">
                                        {{ $pct($u, $sum) }}
                                    </p>
                                </div>
                            </div>

                            <p class="mt-4 text-slate-500">
                                Status tindak lanjut belum tersedia.
                            </p>

                            <form method="dialog">
                                <button type="submit">
                                    Tutup
                                </button>
                            </form>
                        </dialog>
                    @endforeach
                </div>

                {{-- Tampilkan semua Workgroup --}}
                @if (count($list) > 5)
                    <button type="button" class="more" aria-expanded="false" aria-controls="workgroups">
                        Tampilkan semua Workgroup
                        ({{ count($list) }})
                    </button>
                @endif
            </section>

            {{-- KOLOM KANAN --}}
            <div class="grid gap-4">
                {{-- Rasio Temuan SOT --}}
                <section class="sot-panel">
                    <h2>
                        Rasio Temuan SOT
                    </h2>
                    {{-- Grafik donat --}}
                    @if ($total > 0)
                        <div class="mx-auto my-4 grid aspect-square w-full max-w-55 place-items-center rounded-full"
                            style="background: conic-gradient(
                                    #2563eb {{ 100 * $safe / $total }}%,
                                    #dc2626 0);">

                            {{-- Lingkaran tengah --}}
                            <div class="grid size-[72%] place-content-center rounded-full bg-white text-center text-xs">
                                <strong class="text-3xl font-bold text-slate-900">
                                    {{ $a }}
                                </strong>
                                <span class="mt-1">
                                    Observasi aman
                                </span>
                            </div>
                        </div>
                    @else
                        <div class="grid h-48 place-items-center">
                            Data observasi belum tersedia.
                        </div>
                    @endif

                    {{-- Legenda donat --}}
                    <div class="flex flex-wrap justify-center gap-3 text-xs">
                        <span>
                            <b class="text-blue-600">●</b>
                            Aman:
                            {{ $n($safe) }}
                            ({{ $a }})
                        </span>

                        <span>
                            <b class="text-red-600">●</b>
                            Tidak aman:
                            {{ $n($unsafe) }}
                            ({{ $b }})
                        </span>
                    </div>
                </section>

                {{-- Status tindak lanjut --}}
                <section class="sot-panel">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2>
                            Status Tindak Lanjut
                        </h2>

                        <span>
                            {{ $n($unsafe) }}
                            temuan tidak aman
                        </span>
                    </div>
                    <p class="mt-4 text-sm text-slate-900">
                        Status tindak lanjut belum tersedia.
                    </p>
                </section>
            </div>
        </div>

        {{-- SECTION TREN REALISASI PELAPORAN SOT --}}
        <section class="sot-panel">
            <div>
                <h2>
                    Tren Realisasi Pelaporan SOT
                </h2>
                <p>
                    Seluruh perusahaan
                    · Januari sampai Desember 2026
                    · target min. 85%
                </p>
            </div>

            {{-- Kondisi data kosong --}}
            <div
                class="grid h-48 place-items-center text-center text-sm text-slate-500 sm:h-80">
                <p>
                    Realisasi belum tersedia untuk tahun ini.
                </p>
            </div>
        </section>

        {{-- FOOTER --}}
        <footer class="border-t border-slate-200 py-4 text-center text-xs text-slate-500">
            Unit of OHS PT. Semen Tonasa
        </footer>
    </div>
@endsection
