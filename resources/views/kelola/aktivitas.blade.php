@extends('layout.app')
@section('title', 'Riwayat Aktivitas')

@section('page')
@php
    $input = 'mt-1.5 block h-10 w-full min-w-0 rounded-lg border border-slate-300 bg-white px-3 font-normal text-slate-900 focus:outline-2 focus:outline-blue-500';
    $angka = fn ($value) => number_format($value, 0, ',', '.');
@endphp

<div class="@container space-y-5">
    <x-breadcrumb :items="['Dashboard' => route('dashboard'), 'Pengaturan' => null, 'Riwayat Aktivitas' => null]" />

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <header class="flex flex-wrap items-center justify-between gap-3 p-5 sm:p-6">
            <div class="flex items-center gap-3">
                <span class="hidden size-11 place-items-center rounded-xl bg-blue-50 text-blue-600 sm:grid">
                    <i data-lucide="history" class="size-5"></i>
                </span>
                <div>
                    <h2 class="text-lg font-semibold">Aktivitas Unit OHS</h2>
                    <p class="mt-1 text-sm text-slate-500">Retensi autentikasi {{ config('ohs.hari_auth') }} hari · Pengelolaan data {{ config('ohs.hari_aktivitas') }} hari.
                        @unless (config('ohs.bersihkan')) Pembersihan otomatis belum diaktifkan. @endunless</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <p class="text-xs font-medium text-slate-500">Zona waktu WITA (UTC+8)</p>
                @if ($rows->total())
                    <x-ekspor modul="aktivitas" :filter="$filter" title="Semua halaman sesuai filter yang diterapkan" />
                @endif
            </div>
        </header>

        <form method="GET" action="{{ route('aktivitas.index') }}"
            class="grid items-end gap-3 border-y border-slate-200 bg-slate-50/70 p-5 text-sm font-medium text-slate-700 @lg:grid-cols-2 @3xl:grid-cols-3 @6xl:grid-cols-[1.35fr_1fr_1.1fr_1fr_1fr_auto]">
            <label class="min-w-0">Cari aktivitas
                <input class="{{ $input }}" name="q" type="search" maxlength="100"
                    placeholder="Username, ID, atau periode" value="{{ $filter['q'] ?? '' }}">
            </label>
            @foreach (['modul' => ['Modul', $modul], 'aksi' => ['Tindakan', $aksi]] as $field => [$title, $options])
                <label class="min-w-0">{{ $title }}
                    <select class="{{ $input }}" name="{{ $field }}">
                        <option value="">Semua {{ strtolower($title) }}</option>
                        @foreach ($options as $key => $label)
                            <option value="{{ $key }}" @selected(($filter[$field] ?? '') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
            @foreach (['mulai' => 'Dari tanggal', 'akhir' => 'Sampai tanggal'] as $field => $label)
                <label class="min-w-0">{{ $label }}
                    <input class="{{ $input }}" type="date" name="{{ $field }}" value="{{ $filter[$field] ?? '' }}">
                </label>
            @endforeach
            <div class="flex gap-2">
                <button class="ohs-btn ohs-primary" type="submit">Terapkan</button>
                <a class="ohs-btn" href="{{ route('aktivitas.index') }}">Reset</a>
            </div>
            @if ($errors->any())
                <p role="alert" class="col-span-full text-red-700">{{ $errors->first() }}</p>
            @endif
        </form>

        @if ($rows->isEmpty())
            <div class="grid justify-items-center gap-3 px-5 py-14 text-center">
                <i data-lucide="search" class="size-6 text-slate-400"></i>
                <p class="text-sm text-slate-600">{{ array_filter($filter, 'filled') || $rows->currentPage() > 1
                    ? 'Tidak ada aktivitas yang cocok di halaman ini.' : 'Belum ada aktivitas yang tercatat.' }}</p>
                @if (array_filter($filter, 'filled') || $rows->currentPage() > 1)
                    <a class="ohs-btn" href="{{ route('aktivitas.index') }}">Tampilkan semua</a>
                @endif
            </div>
        @else
            <div class="flex flex-wrap justify-between gap-2 px-5 py-4 text-[13px] text-slate-500 sm:px-6">
                <span>Menampilkan {{ $angka($rows->firstItem()) }}–{{ $angka($rows->lastItem()) }} dari {{ $angka($rows->total()) }} aktivitas</span>
                <span>Terbaru lebih dahulu</span>
            </div>
            <table class="w-full text-left text-sm @max-4xl:block">
                <thead class="border-y border-slate-200 bg-slate-50 text-[13px] text-slate-600 @max-4xl:sr-only">
                    <tr>
                        @foreach (['Waktu', 'Pengguna', 'Modul', 'Tindakan', 'Objek dan ringkasan'] as $title)
                            <th scope="col" class="px-5 py-3 font-semibold">{{ $title }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 @max-4xl:block @max-4xl:border-t @max-4xl:border-slate-200">
                    @foreach ($rows as $row)
                        @php
                            $warna = match ($row->aksi) {
                                'terbit', 'pulihkan', 'tambah' => 'bg-emerald-50 text-emerald-800',
                                'ganti', 'ubah' => 'bg-amber-50 text-amber-800',
                                'arsip', 'hapus', 'gagal' => 'bg-red-50 text-red-700',
                                'masuk', 'keluar' => 'bg-slate-100 text-slate-700',
                                default => 'bg-blue-50 text-blue-700',
                            };
                        @endphp
                        <tr class="align-top transition-colors hover:bg-blue-50/40 @max-4xl:grid @max-4xl:grid-cols-2 @max-4xl:gap-3 @max-4xl:p-5">
                            <td class="whitespace-nowrap @4xl:px-5 @4xl:py-4">
                                <time datetime="{{ $row->waktu->toIso8601String() }}">
                                    {{ $row->waktu->translatedFormat('j M Y') }}
                                    <span class="mt-1 block text-xs text-slate-500">{{ $row->waktu->format('H:i:s') }} WITA</span>
                                </time>
                            </td>
                            <td class="min-w-0 wrap-anywhere @4xl:max-w-52 @4xl:px-5 @4xl:py-4">
                                @if ($row->aksi === 'gagal')
                                    <span class="block text-xs text-slate-500">Akun tujuan</span>
                                @endif
                                <span class="font-semibold">{{ $row->username }}</span>
                                <span class="mt-1 block text-xs text-slate-500">{{ $row->peran }} · #{{ $row->pelaku_id }}</span>
                            </td>
                            <td class="text-slate-700 @4xl:px-5 @4xl:py-4">{{ $modul[$row->modul] ?? $row->modul }}</td>
                            <td class="@4xl:px-5 @4xl:py-4">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $warna }}">{{ $aksi[$row->aksi] ?? $row->aksi }}</span>
                            </td>
                            <td class="col-span-full wrap-anywhere @4xl:px-5 @4xl:py-4">
                                <span class="font-medium">{{ $row->objek }}</span>
                                <p class="mt-1 text-xs leading-5 text-slate-500">{{ $row->ringkasan }}</p>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if ($rows->hasPages())
                <div class="border-t border-slate-200 px-5 py-4">
                    <nav aria-label="Halaman aktivitas" class="flex flex-wrap items-center justify-between gap-3 text-sm">
                        <span class="text-slate-500">Halaman {{ $rows->currentPage() }} dari {{ $rows->lastPage() }}</span>
                        <div class="flex gap-2">
                            @foreach (['Sebelumnya' => $rows->previousPageUrl(), 'Berikutnya' => $rows->nextPageUrl()] as $text => $url)
                                @if ($url)
                                    <a class="ohs-btn" href="{{ $url }}">{{ $text }}</a>
                                @else
                                    <button class="ohs-btn" type="button" disabled>{{ $text }}</button>
                                @endif
                            @endforeach
                        </div>
                    </nav>
                </div>
            @endif
        @endif
    </section>
</div>
@endsection
