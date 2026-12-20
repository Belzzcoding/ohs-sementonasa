@extends('layout.master')
@section('title', 'Data Karyawan')

@section('content')
@if ($summary->isEmpty())
    <section class="rounded-2xl border border-slate-200 bg-white px-5 py-14 text-center">
        <i data-lucide="users" class="mx-auto mb-3 size-7 text-blue-600"></i>
        <h2 class="font-semibold">Belum ada data karyawan.</h2>
        @can('karyawan.import')
            <a class="ohs-btn ohs-primary mt-4" href="{{ route('kelola.karyawan.index') }}">Impor data karyawan</a>
        @else
            <p class="mt-1 text-sm text-slate-600">Ringkasan akan tampil setelah data bulanan diimpor.</p>
        @endcan
    </section>
@else
<script id="emp-data" type="application/json">{!! Js::encode($summary) !!}</script>
@php
    $panel = 'min-w-0 rounded-xl border border-slate-200 bg-white p-4 shadow-xs sm:p-6';
    $field = 'mt-2 block w-full min-w-0 rounded-md border border-slate-300 bg-white px-3 py-2 text-base font-normal focus:outline-2 focus:outline-blue-500';
    $btn = 'ohs-btn text-blue-700!';
@endphp

<div class="@container space-y-6 text-slate-900">
    <div>
        <label class="block max-w-70 text-sm font-semibold">
            Periode data
            <select id="emp-period" form="ekspor-karyawan" name="periode" class="{{ $field }}"></select>
        </label>

        <dl class="mt-4 grid gap-3 @lg:grid-cols-2">
            @foreach (['emp-total' => 'Total karyawan', 'emp-count' => 'Departemen'] as $id => $label)
                <div class="{{ $panel }}">
                    <dt class="text-sm font-semibold text-slate-500">{{ $label }}</dt>
                    <dd id="{{ $id }}" class="mt-1 text-[32px] leading-10 font-semibold">–</dd>
                </div>
            @endforeach
        </dl>
    </div>

    <div class="grid items-start gap-4 @4xl:grid-cols-2">
        <section class="{{ $panel }}">
            <h2 class="text-lg font-semibold">Jumlah Karyawan per Departemen</h2>
            <p id="emp-month" class="mt-1 text-[13px] text-slate-500"></p>
            <div class="relative mt-4 h-68 motion-safe:transition-[height] duration-300 ease-out">
                <canvas id="emp-bars" role="img"></canvas>
            </div>
            <button id="emp-toggle" type="button" aria-controls="emp-bars" class="mt-3 {{ $btn }}"></button>
        </section>

        <section class="{{ $panel }}">
            <h2 class="text-lg font-semibold">Tren Jumlah Karyawan Bulanan</h2>
            <div class="relative mt-3 h-74">
                <canvas id="emp-trend" role="img"></canvas>
            </div>
            <p id="emp-note" class="mt-3 text-[13px] text-slate-500">
                Tren akan terlihat setelah data bulan berikutnya tersedia.
            </p>
        </section>
    </div>

    @can('karyawan.detail')
    <section id="emp-list" data-url="{{ route('karyawan.daftar') }}" data-csrf="{{ csrf_token() }}" class="scroll-mt-24 {{ $panel }}">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-semibold">Daftar Karyawan</h2>
            <x-ekspor modul="karyawan" title="Semua halaman sesuai filter yang diterapkan" />
        </div>
        <div class="mt-4 grid gap-3 text-sm font-semibold @2xl:grid-cols-2">
            <label class="min-w-0">Departemen
                <select id="emp-dept" form="ekspor-karyawan" name="departemen" class="{{ $field }}"></select>
            </label>
            <label class="min-w-0">Cari karyawan
                <input id="emp-search" form="ekspor-karyawan" name="q" maxlength="100" type="search" class="{{ $field }}" autocomplete="off"
                    placeholder="Nama, nomor personel, atau jabatan">
            </label>
        </div>
        <p id="emp-status" role="status" class="my-3 text-[13px] text-slate-500">Memuat data karyawan…</p>
        <div id="emp-loading" aria-hidden="true" class="grid gap-4 rounded-xl border border-slate-200 p-4 motion-safe:animate-pulse">
            @for ($i = 0; $i < 5; $i++)
                <div class="grid grid-cols-[1fr_3fr_2fr] gap-6">
                    <span class="h-4 rounded bg-slate-200"></span>
                    <span class="h-4 w-4/5 rounded bg-slate-100"></span>
                    <span class="h-4 rounded bg-slate-100"></span>
                </div>
            @endfor
        </div>
        <div class="flex flex-wrap gap-2">
            <button id="emp-retry" class="ohs-btn" type="button" hidden>Coba lagi</button>
            <button id="emp-reset" class="ohs-btn" type="button" hidden>Hapus filter</button>
            <a id="emp-login" class="ohs-btn" href="{{ route('login') }}" hidden>Buka kembali aplikasi</a>
        </div>
        <noscript>Aktifkan JavaScript untuk menampilkan daftar dan grafik karyawan.</noscript>
        <div id="emp-table" hidden class="overflow-x-auto rounded-xl border border-slate-200">
            <table class="w-full min-w-262.5 text-left text-sm [&_td]:wrap-anywhere [&_td]:px-3 [&_td]:py-2.5 [&_th]:px-3 [&_th]:py-2.5">
                <caption class="sr-only">Daftar Karyawan</caption>
                <colgroup><col class="w-[10%]"><col class="w-1/4"><col class="w-1/4"><col class="w-[27%]"><col></colgroup>
                <thead class="bg-slate-100">
                    <tr>
                        @foreach (['No. Personel', 'Nama Karyawan', 'Jabatan', 'Departemen', 'Tanggal Pensiun'] as $title)
                            <th scope="col">{{ $title }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody id="emp-rows" class="divide-y divide-slate-200 border-t border-slate-200
                    [&_td:nth-child(2)]:font-medium [&_tr:hover]:bg-blue-50"></tbody>
            </table>
        </div>
        <nav id="emp-pages" hidden aria-label="Halaman karyawan" class="mt-4 flex flex-wrap justify-end gap-2">
            <button id="emp-prev" type="button" class="{{ $btn }}">Sebelumnya</button>
            <button id="emp-next" type="button" class="{{ $btn }}">Berikutnya</button>
        </nav>
    </section>

    @endcan

    <footer class="border-t border-slate-200 py-4 text-center text-xs text-slate-500">
        Unit of OHS PT. Semen Tonasa
    </footer>
</div>
@endif
@endsection
