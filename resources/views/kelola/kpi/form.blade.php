@extends('layout.app')
@section('title', 'KPI '.$judul)

@section('page')
@php
    $back = route('kelola.kpi.index', $filter);
    $field = 'w-full min-w-0 rounded-lg border border-slate-300 bg-white px-3 py-2 text-right text-sm tabular-nums focus:outline-2 focus:outline-blue-500';
    $fmt = fn ($n) => $n === null ? '–' : number_format($n, 1, ',', '.').'%';
    $live = $kpi->publikasi['total'] ?? null;
    $terkunci = (bool) $kpi->terkunci;
    $value = fn ($key) => is_scalar($old = $terkunci ? ($input[$key] ?? '') : old($key, $input[$key] ?? '')) ? $old : '';
    $versi = old('versi', $kpi->versi ?? 0);
    $ready = $kpi->draf && $hasil['total'] !== null && !$errors->any();
@endphp
<x-breadcrumb :items="['Dashboard' => route('dashboard'), 'Kelola KPI' => $back, $judul => null]" />

@if ($errors->any())
    <div role="alert" class="mt-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
        @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        @error('versi')<a class="font-semibold underline" href="{{ route('kelola.kpi.edit', $periode) }}">Muat versi terbaru</a>@enderror
    </div>
@endif

<div class="mt-5 grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_18rem]">
    <form id="{{ $terkunci ? 'kpi-baca' : 'kpi-form' }}" method="POST" action="{{ route('kelola.kpi.simpan', $periode) }}"
        data-preview="{{ route('kelola.kpi.hitung') }}" class="min-w-0 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        @csrf
        @method('PUT')
        <input type="hidden" name="versi" value="{{ is_scalar($versi) ? $versi : 0 }}">

        <header class="border-b border-slate-200 p-5">
            <h2 class="text-lg font-semibold">Realisasi dan target</h2>
            <p class="mt-1 text-sm text-slate-500">@if ($terkunci) Periode terkunci. Data hanya bisa dibaca. @else Isi angka bulan {{ $judul }}. Kosongkan nilai yang belum tersedia. @endif</p>
        </header>
        <div class="hidden grid-cols-[minmax(0,1fr)_7rem_7rem_5rem] gap-4 bg-slate-50 px-5 py-3 text-right text-xs font-semibold text-slate-600 md:grid">
            <span class="text-left">Indikator dan bobot</span><span>Realisasi</span><span>Target</span><span>Skor</span>
        </div>
        <div class="divide-y divide-slate-100">
            @foreach ($indikator as $key => [$name, $label, $icon, $weight, $fixed])
                @php($rate = in_array($key, ['ltifr', 'ltisr']))
                <div class="grid grid-cols-[1fr_1fr_4.75rem] items-end gap-3 px-4 py-4 text-sm md:grid-cols-[minmax(0,1fr)_7rem_7rem_5rem] md:items-center md:gap-4 md:px-5">
                    <div class="col-span-full flex items-center gap-3 md:col-span-1">
                        <span class="hidden size-9 shrink-0 place-items-center rounded-lg bg-blue-50 text-blue-600 sm:grid">
                            <i data-lucide="{{ $icon }}" class="size-4"></i>
                        </span>
                        <div>
                            <strong class="font-semibold">{{ $name }}</strong> <span class="ml-1 text-xs text-slate-500">{{ $weight }}%</span>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $label }}</p>
                        </div>
                    </div>
                    <label class="min-w-0">
                        <span class="mb-1 block text-xs text-slate-500 md:sr-only">Realisasi <span class="sr-only">{{ $name }}</span></span>
                        <input name="{{ $key }}" inputmode="{{ $rate ? 'decimal' : 'numeric' }}" class="{{ $field }} disabled:bg-slate-50" @disabled($terkunci)
                            value="{{ $value($key) }}" placeholder="{{ $rate ? '0,00' : '–' }}" autocomplete="off">
                    </label>
                    @if ($fixed === null)
                        <label class="min-w-0">
                            <span class="mb-1 block text-xs text-slate-500 md:sr-only">Target <span class="sr-only">{{ $name }}</span></span>
                            <input name="target_{{ $key }}" inputmode="numeric" class="{{ $field }} disabled:bg-slate-50" @disabled($terkunci)
                                value="{{ $value('target_'.$key) }}" placeholder="Orang" autocomplete="off">
                        </label>
                    @else
                        <div class="pb-2 text-right text-slate-600 md:pb-0">
                            <span class="mb-3 block text-xs md:hidden">Target</span>
                            {{ $rate ? '≤ '.str_replace('.', ',', $fixed) : '0 kejadian' }}
                        </div>
                    @endif
                    <div class="pb-2 text-right md:pb-0">
                        <span class="mb-3 block text-xs text-slate-500 md:hidden">Skor</span>
                        <output data-score="{{ $key }}" class="text-sm font-semibold tabular-nums break-all">{{ $fmt($hasil['cards'][$key]['score']) }}</output>
                    </div>
                </div>
            @endforeach
        </div>
    </form>

    <aside class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs lg:sticky lg:top-24">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold">{{ $judul }}</h2>
            <span id="kpi-status" class="rounded-lg bg-blue-50 px-2 py-1 text-xs font-medium text-blue-800">
                {{ $kpi->draf ? ($live !== null ? 'Revisi' : 'Draf') : ($kpi->exists ? 'Terbit' : 'Baru') }}
            </span>
        </div>
        <div class="my-5" aria-live="polite">
            <p class="text-sm text-slate-500">Skor Safety Performance</p>
            <p id="kpi-total" class="my-1 text-4xl font-bold tracking-tight break-all">{{ $fmt($hasil['total']) }}</p>
            <div class="flex justify-between text-xs text-slate-600">
                <span><span id="kpi-count">{{ $hasil['lengkap'] }}</span>/8 lengkap</span><span>Target ≥ {{ $target }}%</span>
            </div>
            <progress id="kpi-progress" class="mt-3 block h-1.5 w-full accent-blue-600" max="8" value="{{ $hasil['lengkap'] }}"></progress>
            <p id="kpi-alert" class="mt-3 text-xs text-amber-800 empty:hidden">{{ implode(' ', $hasil['masalah']) }}</p>
        </div>
        @if ($live !== null)
            <a class="mb-4 flex items-center justify-between border-y border-slate-100 py-3 text-sm text-blue-700 hover:underline" href="{{ route('dashboard', $filter) }}">
                Skor terbit {{ $fmt($live) }} <i data-lucide="external-link" class="size-4"></i>
            </a>
        @endif
        <div class="grid gap-2">
            @if ($terkunci)
                <a href="{{ route('kelola.periode.index', compact('periode')) }}" class="ohs-btn">Manajemen Periode</a>
            @else
                @can($kpi->exists ? 'data.update' : 'data.create')
                    <button id="kpi-save" form="kpi-form" class="ohs-btn {{ $ready && auth()->user()->can('kpi.publish') ? '' : 'ohs-primary' }}"
                            @disabled($errors->has('versi'))>Simpan draf</button>
                @endcan
                @can('kpi.publish')
                    <button type="button" id="kpi-publish" data-open="kpi-confirm" class="ohs-btn ohs-primary" @disabled(!$ready)>
                        Terbitkan ke Dashboard
                    </button>
                @endcan
            @endif
            <a href="{{ $back }}" class="ohs-btn">Kembali ke daftar</a>
        </div>
        <p class="mt-4 text-xs leading-5 text-slate-500">
            @if ($terkunci)
                Hubungi Admin atau Super Admin untuk membuka kembali periode ini.
            @elseif (auth()->user()->can('kpi.publish'))
                Simpan draf lengkap sebelum menerbitkan. Skor yang sudah terbit tetap tampil selama revisi.
            @else
                Draf perlu diterbitkan oleh Admin atau Super Admin agar tampil di Dashboard.
            @endif
        </p>
    </aside>
</div>
@endsection

@push('dialogs')
@if (!$terkunci && auth()->user()->can('kpi.publish'))
    <dialog id="kpi-confirm" aria-labelledby="kpi-title" class="m-auto w-96 max-w-[92vw] rounded-2xl p-6 backdrop:bg-slate-950/40">
        <h2 id="kpi-title" class="text-lg font-semibold">Terbitkan KPI {{ $judul }}?</h2>
        <p class="mt-2 text-sm text-slate-600">Skor {{ $fmt($hasil['total']) }} akan terlihat oleh semua pengguna Dashboard.
            @if ($live !== null) Skor ini menggantikan {{ $fmt($live) }}. @endif
        </p>
        <form class="mt-5 flex justify-end gap-2" method="POST" action="{{ route('kelola.kpi.terbitkan', $periode) }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="versi" value="{{ $kpi->versi }}">
            <button type="button" class="ohs-btn" data-dismiss>Batal</button>
            <button class="ohs-btn ohs-primary" @disabled(!$ready)>Terbitkan</button>
        </form>
    </dialog>
@endif
@endpush
