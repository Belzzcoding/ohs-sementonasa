@extends('layout.master')
@section('title', 'Dashboard Utama Unit OHS')

@section('content')
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <form id="period" method="GET" action="{{ route('dashboard') }}" class="grid grid-cols-2 gap-3 text-sm text-slate-600 sm:flex sm:gap-4">
        <label class="grid gap-1 sm:flex sm:items-center sm:gap-2">
            Tahun
            <select name="tahun" class="min-w-0 rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-slate-900 sm:py-2">
                @foreach ($years as $y)
                    <option value="{{ $y }}" @selected($y === $year)>{{ $y }}</option>
                @endforeach
            </select>
        </label>
        <label class="grid gap-1 sm:flex sm:items-center sm:gap-2">
            Bulan
            <select name="bulan" class="min-w-0 rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-slate-900 sm:py-2">
                @foreach ($months as $name)
                    <option value="{{ $loop->iteration }}" @selected($loop->iteration === $month)>
                        {{ $name }}
                    </option>
                @endforeach
            </select>
        </label>
    </form>
    @if ($cards)
        <x-ekspor modul="kpi" :filter="['periode' => sprintf('%04d-%02d', $year, $month)]" />
    @endif
</div>

@php
    $period = $months[$month-1].' '.$year;
    $prev = substr($months[($month + 10) % 12], 0, 3);
@endphp

<div class="space-y-5">

    {{-- Skor Safety Performance --}}
    <section class="rounded-xl border border-slate-200 border-l-4 border-l-blue-600 bg-white p-5 shadow-xs">
        <div class="grid items-center gap-4 md:grid-cols-[1.12fr_1fr]">
            <div>
                <h2 class="text-sm font-semibold text-slate-500">Skor Safety Performance</h2>
                @if($cards)
                    <x-score :value="$trend[$month]" :previous="$previousTotal" :month="$prev" :target="$target" class="my-1 text-[44px] leading-tight"/>
                @else
                    <p class="my-3 font-medium">Data belum tersedia</p>
                @endif
                <p class="mt-2 text-[13px] text-slate-500">Target ≥ {{ $target }}% · skor bulan {{ $period }}</p>
            </div>
            <div class="min-w-0">
                <div class="flex items-center justify-between gap-1 text-[13px] font-semibold text-slate-500">
                    Tren Skor Total {{ $year }}
                    <span class="rounded-full border border-blue-200 bg-blue-50 px-2 py-0.5 text-[11px] text-blue-700">
                        <span class="inline-block w-5 align-middle border-t-2 border-dashed border-red-500"></span> Target ≥ {{ $target }}%
                    </span>
                </div>
                <div class="relative mt-2 h-35">
                    <canvas id="trend" data-target="{{ $target }}" data-values="{{ json_encode(array_values($trend)) }}" aria-label="Skor bulanan {{ $year }}" role="img"></canvas>
                </div>
                <ul class="sr-only">@foreach($trend as $i=>$n)<li>{{ $months[$i-1] }} {{ $n===null ? 'Belum ada data' : round($n,1).'%' }}</li>@endforeach</ul>
            </div>
        </div>
        @if($cards)
            <details class="mt-4 border-t border-slate-200 pt-3 text-sm">
                <summary class="cursor-pointer font-medium text-blue-600">Lihat perhitungan skor total</summary>
                <table class="mt-3 w-full text-right text-xs leading-6">
                    <tr><th class="text-left">Indikator</th><th>Skor</th><th>Bobot</th><th>Kontribusi</th></tr>
                    @foreach($cards as $k)
                        <tr><td class="text-left">{{ $k['name'] }}</td><td>{{ number_format($k['score'],1,',','') }}%</td>
                            <td>{{ $k['weight'] }}%</td><td>{{ number_format($k['score']*$k['weight']/100,2,',','') }} poin</td></tr>
                    @endforeach
                </table>
            </details>
        @endif
    </section>

    {{-- Indikator Safety Performance --}}
    @if ($cards)
        <div class="flex flex-wrap items-center justify-between gap-1">
            <h2 class="text-lg font-semibold">Indikator Safety Performance</h2>
            <p class="text-[13px] text-slate-500">Periode: <b class="text-slate-900">{{ $period }}</b> · Klik kartu untuk detail</p>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach($cards as $k)
                <button data-open="kpi-{{ $loop->index }}" class="flex flex-col gap-1.5 rounded-xl border border-slate-200 bg-white p-4 text-left shadow-xs transition hover:border-blue-400 hover:shadow-md">
                    <span class="flex items-center gap-3">
                        <span class="rounded-lg bg-blue-50 p-2 text-blue-600"><i data-lucide="{{ $k['icon'] }}" class="size-5"></i></span>
                        <span class="text-xs text-slate-500"><strong class="block text-[15px] leading-5 text-slate-900">{{ $k['name'] }}</strong>{{ $k['label'] }}</span>
                    </span>
                    <x-score :value="$k['score']" :previous="$k['previous']" :month="$prev" class="text-[34px] leading-tight"/>
                    <span class="text-xs text-slate-500">Realisasi {{ $k['info'] }}</span>
                    <span class="mt-auto pt-1 text-xs font-medium text-blue-600">Lihat detail  ›</span>
                </button>
                <dialog id="kpi-{{ $loop->index }}" aria-label="{{ $k['name'] }}" class="m-auto w-96 rounded-xl p-6 text-sm backdrop:bg-slate-950/50">
                    <h3 class="text-lg font-bold">{{ $k['name'] }} · {{ $period }}</h3>
                    <p class="mb-3 text-slate-500">{{ $k['label'] }}</p>
                    <p>Realisasi {{ $k['info'] }}</p>
                    <p>Bobot {{ $k['weight'] }}% · Kontribusi {{ number_format($k['score']*$k['weight']/100,2,',','') }} poin</p>
                    <form method="dialog"><button class="mt-5 rounded-lg bg-blue-600 px-4 py-2 text-white">Tutup</button></form>
                </dialog>
            @endforeach
        </div>
    @else
        <p class="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-600">
            Belum ada KPI yang diterbitkan untuk {{ $period }}.
        </p>
    @endif

    {{-- Jadwal Kegiatan OHS --}}
    <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
        <div class="flex flex-wrap items-center gap-3">
            <h2 class="text-lg font-semibold">Jadwal Kegiatan OHS</h2>
            <a href="{{ route('agenda') }}"
                class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-blue-600 transition hover:border-blue-400 hover:bg-blue-50">
                <i data-lucide="calendar-days" class="size-3.5"></i>
                Lihat Agenda
            </a>
        </div>
        @if ($agendaMendatang->isEmpty())
            <p class="mt-3 text-sm text-slate-500">Belum ada jadwal mendatang.</p>
        @else
            <ul class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($agendaMendatang as $item)
                    <li>
                        <a href="{{ route('agenda.show', $item) }}"
                            class="flex h-full flex-col gap-2 rounded-lg border border-slate-200 p-4 transition hover:border-blue-400 hover:shadow-sm">
                            <div class="flex items-start justify-between gap-2">
                                <span class="font-semibold text-slate-900">{{ $item->judul }}</span>
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">
                                    {{ $item->jenis_kegiatan }}
                                </span>
                            </div>
                            <div class="flex items-center gap-1.5 text-xs text-slate-500">
                                <i data-lucide="calendar-days" class="size-3.5 shrink-0"></i>
                                {{ $item->mulai_pada->timezone('Asia/Makassar')->locale('id')->translatedFormat('j M Y, H.i') }} WITA
                            </div>
                            <div class="flex items-center gap-1.5 text-xs text-slate-500">
                                <i data-lucide="map-pin" class="size-3.5 shrink-0"></i>{{ $item->lokasi }}
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Quick Access --}}
    <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
        <h2 class="text-lg font-semibold">Quick Access</h2>
        @php
            $quick = [
                ['label' => 'Sertifikasi', 'icon' => 'clipboard-check'],
                ['label' => 'P2K3', 'icon' => 'users'],
                ['label' => 'CSMS', 'icon' => 'hard-hat'],
                ['label' => 'SLO', 'icon' => 'book-open'],
                ['label' => 'Opex & Capex', 'icon' => 'briefcase'],
            ];
        @endphp
        <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
            @foreach ($quick as $q)
                <a href="{{ route('dokumen') }}"
                    class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm font-medium transition hover:border-blue-400">
                    <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-blue-50 text-blue-600">
                        <i data-lucide="{{ $q['icon'] }}" class="size-4"></i>
                    </span>
                    <span class="truncate">{{ $q['label'] }}</span>
                </a>
            @endforeach
        </div>
    </section>

</div>
@endsection