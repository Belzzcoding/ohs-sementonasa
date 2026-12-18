@extends('layout.master')
@section('title', 'Data Karyawan')

@section('content')
@if ($summary->isEmpty())
    <p class="text-sm text-slate-500">Belum ada data karyawan.</p>
@else
<script id="emp-data" type="application/json">{!! Js::encode($summary) !!}</script>
@php
    $panel = 'min-w-0 rounded-xl border border-slate-200 bg-white p-4 shadow-xs sm:p-6';
    $field = 'mt-2 block w-full min-w-0 rounded-md border border-slate-300 bg-white px-3 py-2 text-base font-normal focus:outline-2 focus:outline-blue-500';
    $btn = 'rounded-md border border-blue-600 px-2 py-1 text-sm text-blue-600 enabled:hover:bg-blue-50 disabled:opacity-50 disabled:cursor-not-allowed!';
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
        <div id="emp-table" class="overflow-x-auto rounded-xl border border-slate-200">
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
        <nav id="emp-pages" aria-label="Halaman karyawan" class="mt-4 flex justify-end gap-2">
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
