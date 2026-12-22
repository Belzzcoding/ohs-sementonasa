@extends('layout.master')
@section('title', 'Agenda Kegiatan OHS')

@section('content')
<div id="agenda" class="max-w-6xl text-slate-900">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold">Agenda Kegiatan OHS</h2>
            <p class="mt-1 text-[13px] text-slate-500">
                Kalender bulanan dan daftar kegiatan.
            </p>
        </div>
        @can('kelola.view')
            <a href="{{ route('kelola.agenda.index') }}" class="ohs-btn">
                <i data-lucide="settings-2" class="size-4"></i>
                <span class="hidden sm:inline">Kelola Agenda</span>
            </a>
        @endcan
    </div>

    <form method="GET" action="{{ route('agenda') }}" class="mt-4 grid gap-3 text-sm sm:grid-cols-[auto_auto_auto_auto_auto]">
        <label class="grid gap-1">
            Tahun
            <select name="tahun" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-slate-900">
                @foreach (range($year - 1, $year + 1) as $y)
                    <option value="{{ $y }}" @selected($y === $year)>{{ $y }}</option>
                @endforeach
            </select>
        </label>
        <label class="grid gap-1">
            Bulan
            <select name="bulan" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-slate-900">
                @foreach ($months as $i => $nama)
                    <option value="{{ $i + 1 }}" @selected($i + 1 === $month)>{{ $nama }}</option>
                @endforeach
            </select>
        </label>
        <label class="grid gap-1">
            Jenis
            <select name="jenis" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-slate-900">
                <option value="">Semua jenis</option>
                @foreach ($jenis as $j)
                    <option value="{{ $j }}" @selected(request('jenis') === $j)>{{ $j }}</option>
                @endforeach
            </select>
        </label>
        <label class="grid gap-1">
            Status
            <select name="status" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-slate-900">
                <option value="">Semua status</option>
                @foreach (\App\Models\Agenda::STATUS as $kode => $label)
                    <option value="{{ $kode }}" @selected(request('status') === $kode)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <div class="flex items-end">
            <button type="submit" class="ohs-btn ohs-primary">
                <i data-lucide="search" class="size-4"></i>
                Terapkan
            </button>
        </div>
    </form>

    {{-- Kalender bulanan --}}
    @php
        $totalCells = $offset + $daysInMonth;
        $totalWeeks = (int) ceil($totalCells / 7);
        $sisa = $totalWeeks * 7 - $totalCells;
        $today = now('Asia/Makassar');
        $todayDay = ($today->year === $year && $today->month === $month) ? $today->day : null;
    @endphp

    <section class="mt-5 rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
        <h3 class="mb-3 text-base font-semibold">{{ $months[$month - 1] }} {{ $year }}</h3>
        <div class="grid grid-cols-7 gap-1 text-xs">
            @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $hari)
                <div class="p-2 text-center font-semibold text-slate-500">{{ $hari }}</div>
            @endforeach
            @for ($i = 0; $i < $offset; $i++)
                <div></div>
            @endfor
            @for ($day = 1; $day <= $daysInMonth; $day++)
                @php $items = $byDay->get($day, collect()); @endphp
                <div @class([
                    'min-h-20 rounded-lg border p-2 text-xs',
                    'border-slate-200' => $day !== $todayDay,
                    'border-blue-500 bg-blue-50/40' => $day === $todayDay,
                ])>
                    <div class="font-semibold text-slate-700">{{ $day }}</div>
                    @foreach ($items as $item)
                        <a href="{{ route('agenda.show', $item) }}" @class([
                            'mt-1 block truncate rounded px-1 py-0.5 text-[11px]',
                            'bg-blue-100 text-blue-700' => $item->status === 'terjadwal',
                            'bg-red-100 text-red-700 line-through' => $item->status === 'batal',
                            'bg-emerald-100 text-emerald-700' => $item->status === 'selesai',
                        ]) title="{{ $item->judul }}">{{ $item->judul }}</a>
                    @endforeach
                </div>
            @endfor
            @for ($i = 0; $i < $sisa; $i++)
                <div></div>
            @endfor
        </div>
    </section>

    {{-- Daftar kegiatan bulan terpilih --}}
    <section class="mt-5 rounded-xl border border-slate-200 bg-white shadow-xs">
        <header class="border-b border-slate-200 p-4">
            <h3 class="text-base font-semibold">Daftar kegiatan {{ $months[$month - 1] }} {{ $year }}</h3>
        </header>
        <ul class="divide-y divide-slate-100">
            @forelse ($agenda as $item)
                <li class="flex flex-wrap items-start justify-between gap-3 p-4">
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('agenda.show', $item) }}" class="font-semibold hover:text-blue-600">
                            {{ $item->judul }}
                        </a>
                        <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                            <span class="inline-flex items-center gap-1">
                                <i data-lucide="calendar-days" class="size-3.5"></i>
                                {{ $item->mulai_pada->timezone('Asia/Makassar')->locale('id')->translatedFormat('j M Y, H.i') }} WITA
                            </span>
                            <span class="inline-flex items-center gap-1">
                                <i data-lucide="map-pin" class="size-3.5"></i>{{ $item->lokasi }}
                            </span>
                            <span>{{ $item->jenis_kegiatan }}</span>
                        </div>
                    </div>
                    <span @class([
                        'rounded-full px-3 py-1 text-xs font-semibold',
                        'bg-blue-100 text-blue-700' => $item->status === 'terjadwal',
                        'bg-red-100 text-red-700' => $item->status === 'batal',
                        'bg-emerald-100 text-emerald-700' => $item->status === 'selesai',
                    ])>{{ $item->labelStatus() }}</span>
                </li>
            @empty
                <li class="p-8 text-center text-sm text-slate-500">
                    Belum ada kegiatan pada bulan ini.
                </li>
            @endforelse
        </ul>
    </section>
</div>
@endsection