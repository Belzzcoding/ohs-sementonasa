@extends('layout.master')
@section('title', 'Dashboard Utama Unit OHS')

{{-- Filter navbar --}}
@section('filters')
    <form id="period" method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2 text-xs text-slate-500 sm:gap-3">

        {{-- Filter tahun --}}
        <label for="tahun">
            Tahun
            <select id="tahun" name="tahun" class="ml-1 cursor-pointer rounded-lg border border-slate-200 bg-white p-2 text-sm text-slate-900 focus:border-blue-500 focus:outline-none">
                <option value="2026">2026</option>
            </select>
        </label>

        {{-- Filter bulan --}}
        <label for="bulan">
            Bulan
            <select id="bulan" name="bulan" class="ml-1 cursor-pointer rounded-lg border border-slate-200 bg-white p-2 text-sm text-slate-900 focus:border-blue-500 focus:outline-none">
                @foreach ($months as $i => $name)
                    <option value="{{ $i + 1 }}" @selected($i + 1 === $month)>
                        {{ substr($name, 0, 3) }}
                    </option>
                @endforeach
            </select>
        </label>

        {{-- Terakhir diperbarui --}}
        <div class="hidden text-right sm:block">
            <span class="block text-xs text-slate-500">
                Terakhir diperbarui
            </span>

            <strong class="block text-[13px] text-slate-900">
                24 November 2026
            </strong>
        </div>

        {{-- Refresh --}}
        <button type="submit" aria-label="Muat ulang data" title="Muat ulang data" class="ml-auto cursor-pointer rounded-xl border border-slate-200 p-2.5 text-slate-900 transition hover:bg-slate-100">
            <i data-lucide="refresh-cw" class="size-5"></i>
        </button>
    </form>
@endsection

@section('content')
    @php
        $period = $months[$month - 1] . ' 2026';

        $prev = substr(
            $months[$month - 2] ?? '',
            0,
            3
        );
    @endphp

    {{-- SKOR TOTAL SAFETY PERFORMANCE --}}
    <section class="rounded-xl border border-slate-200 border-l-4 border-l-blue-600 bg-white p-5 shadow-xs">
        <div class="grid items-center gap-4 md:grid-cols-[1.12fr_1fr]">
            {{-- Skor utama --}}
            <div>
                <h2 class="text-sm font-semibold text-slate-500">
                    Skor Safety Performance
                </h2>

                @if ($cards)
                    <x-score
                        :value="$trend[$month]"
                        :previous="$trend[$month - 1] ?? null"
                        :month="$prev"
                        :target="85"
                        class="my-1 text-[44px] leading-tight"
                    />

                @else
                    <p class="my-3 font-medium text-slate-500">
                        Data belum tersedia
                    </p>
                @endif

                <p class="mt-2 text-[13px] text-slate-500">
                    Target ≥ 85% · skor bulan {{ $period }}
                </p>
            </div>

            {{-- Grafik tren --}}
            <div class="min-w-0">
                <div class="flex items-center justify-between gap-1 text-[13px] font-semibold text-slate-500">
                    <h3>
                        Tren Skor Total 2026
                    </h3>

                    {{-- Legenda target --}}
                    <span class="inline-flex items-center gap-1 rounded-full border border-blue-200 bg-blue-50 px-2 py-0.5 text-[11px] text-blue-700">
                        <spanclass="inline-block w-5 border-t-2 border-dashed border-red-500"></spanclass=>
                        Target ≥ 85%
                    </span>
                </div>

                {{-- Canvas Chart.js --}}
                <div class="relative mt-2 h-35">
                    <canvas
                        id="trend"
                        data-values="{{ json_encode(array_values($trend)) }}"
                        aria-label="Grafik skor bulanan 2026"
                        role="img"
                    ></canvas>
                </div>

                {{-- Alternatif teks untuk pembaca layar --}}
                <ul class="sr-only">
                    @foreach ($trend as $i => $value)
                        <li>
                            {{ $months[$i - 1] }}
                            {{ $value === null
                                ? 'Belum ada data'
                                : round($value, 1) . '%' }}
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        {{-- Perhitungan skor total --}}
        @if ($cards)
            <details class="mt-4 border-t border-slate-200 pt-3 text-sm">
                <summary class="cursor-pointer font-medium text-blue-600 hover:text-blue-800">
                    Lihat perhitungan skor total
                </summary>

                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-80 text-right text-xs leading-6">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="p-2 text-left">
                                    Indikator
                                </th>
                                <th class="p-2">
                                    Skor
                                </th>
                                <th class="p-2">
                                    Bobot
                                </th>
                                <th class="p-2">
                                    Kontribusi
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cards as $card)
                                <tr class="border-b border-slate-100">
                                    <td class="p-2 text-left">
                                        {{ $card['name'] }}
                                    </td>
                                    <td class="p-2">
                                        {{ number_format(
                                            $card['score'],
                                            1,
                                            ',',
                                            '.'
                                        ) }}%
                                    </td>
                                    <td class="p-2">
                                        {{ $card['weight'] }}%
                                    </td>
                                    <td class="p-2">
                                        {{ number_format(
                                            $card['score']
                                            * $card['weight']
                                            / 100,
                                            2,
                                            ',',
                                            '.'
                                        ) }} poin
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="bg-blue-50 font-semibold">
                                <td colspan="3" class="p-2 text-left">
                                    Skor Total
                                </td>
                                <td class="p-2">
                                    {{ number_format(
                                        $trend[$month],
                                        1,
                                        ',',
                                        '.'
                                    ) }}%
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </details>
        @endif
    </section>

    {{-- HEADER INDIKATOR KPI --}}
    <div class="mt-5 mb-3 flex flex-wrap items-center justify-between gap-1">
        <h2 class="text-lg font-semibold text-slate-900">
            Indikator Safety Performance
        </h2>
        <p class="text-[13px] text-slate-500">
            Periode:
            <strong class="text-slate-900">
                {{ $period }}
            </strong>
            · Klik kartu untuk detail
        </p>
    </div>

    {{-- ========================================= --}}
    {{-- KARTU INDIKATOR KPI --}}
    {{-- ========================================= --}}

    <div
        class="grid grid-cols-1 gap-4
               sm:grid-cols-2 lg:grid-cols-4"
    >

        @forelse ($cards as $card)

            {{-- Kartu KPI --}}
            <button type="button" data-open="kpi-{{ $loop->index }}" class="flex cursor-pointer flex-col gap-1.5 rounded-xl border border-slate-200 bg-white p-4 text-left shadow-xs transition duration-200 hover:border-blue-400 hover:shadow-md">
                {{-- Ikon dan judul --}}
                <span class="flex items-center gap-3">
                    <span class="shrink-0 rounded-lg bg-blue-50 p-2 text-blue-600">
                        <i data-lucide="{{ $card['icon'] }}" class="size-5"></i>
                    </span>

                    <span class="text-xs text-slate-500">
                        <strong class="block text-[15px] leading-5 text-slate-900">
                            {{ $card['name'] }}
                        </strong>
                        {{ $card['label'] }}
                    </span>
                </span>

                {{-- Skor dan status --}}
                <x-score
                    :value="$card['score']"
                    :previous="$card['previous']"
                    :month="$prev"
                    class="text-[34px] leading-tight"
                />

                {{-- Realisasi --}}
                <span class="text-xs text-slate-500">
                    Realisasi {{ $card['info'] }}
                </span>

                {{-- Lihat detail --}}
                <span class="mt-auto inline-flex items-center gap-1 pt-1 text-xs font-medium text-blue-600">
                    Lihat detail
                    <i data-lucide="chevron-right" class="size-3"></i>
                </span>
            </button>

            {{-- Modal detail KPI --}}
            <dialog id="kpi-{{ $loop->index }}" aria-label="{{ $card['name'] }}" class="m-auto w-96 max-w-[92vw] rounded-xl bg-white p-6 text-sm text-slate-900 shadow-xl backdrop:bg-slate-950/50">
                <h3 class="text-lg font-bold">
                    {{ $card['name'] }}
                </h3>
                <p class="mb-3 text-slate-500">
                    {{ $card['label'] }}
                </p>
                <p class="mb-4 text-slate-500">
                    {{ $period }}
                </p>

                <x-score
                    :value="$card['score']"
                    :previous="$card['previous']"
                    :month="$prev"
                    class="mb-2 text-3xl"/>

                <div class="mt-4 space-y-2 rounded-lg bg-slate-50 p-4">
                    <p>
                        Realisasi {{ $card['info'] }}
                    </p>
                    <p>
                        Bobot {{ $card['weight'] }}%
                    </p>
                    <p>
                        Kontribusi
                        <strong>
                            {{ number_format(
                                $card['score']
                                * $card['weight']
                                / 100,
                                2,
                                ',',
                                '.'
                            ) }} poin
                        </strong>
                    </p>
                </div>

                <form method="dialog" class="mt-5 flex justify-end">
                    <button type="submit" class="cursor-pointer rounded-lg bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">
                        Tutup
                    </button>
                </form>
            </dialog>
        @empty

            <div class="col-span-full rounded-xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500">
                Data indikator untuk {{ $period }}
                belum tersedia.
            </div>
        @endforelse
    </div>

    {{-- Keterangan selama pengembangan --}}
    <p class="mt-4 text-xs text-slate-500">
        Data contoh · PRD dan referensi tampilan 2026
    </p>
@endsection
