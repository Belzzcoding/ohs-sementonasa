@extends('layout.master')
@section('title', 'Data Karyawan')

@section('content')
@if (empty($roster))
    {{-- Kondisi ketika data belum tersedia --}}
    <p class="text-sm text-slate-500">
        Belum ada data karyawan.
    </p>
@else
    {{-- Data karyawan dari controller --}}
    <script id="emp-data" type="application/json">
        {!! Js::encode($roster) !!}
    </script>

    @php
        // Class yang digunakan berulang kali.
        $panel = 'min-w-0 rounded-xl border border-slate-200 bg-white p-4 shadow-xs sm:p-6';
        $field = 'mt-2 block w-full min-w-0 rounded-md border border-slate-300 bg-white px-3 py-2 text-base font-normal focus:outline-2 focus:outline-blue-500';
        $btn = 'rounded-md border border-blue-600 px-2 py-1
                text-sm text-blue-600
                enabled:hover:bg-blue-50
                disabled:opacity-50
                disabled:cursor-not-allowed!';
    @endphp

    <div class="@container space-y-6 text-slate-900">
        {{-- FILTER PERIODE DAN RINGKASAN KARYAWAN --}}
        <div>
            {{-- Filter periode --}}
            <label class="block max-w-70 text-sm font-semibold">
                Periode data
                <select id="emp-period" class="{{ $field }}"></select>
            </label>

            {{-- Kartu ringkasan --}}
            <dl class="mt-4 grid gap-3 @lg:grid-cols-2">
                {{-- Total karyawan --}}
                <div class="{{ $panel }}">
                    <dt class="text-sm font-semibold text-slate-500">
                        Total karyawan
                    </dt>
                    <dd id="emp-total" class="mt-1 text-[32px] leading-10 font-semibold">
                        –
                    </dd>
                </div>

                {{-- Total departemen --}}
                <div class="{{ $panel }}">
                    <dt class="text-sm font-semibold text-slate-500">
                        Departemen
                    </dt>
                    <dd id="emp-count" class="mt-1 text-[32px] leading-10 font-semibold">
                        –
                    </dd>
                </div>
            </dl>
        </div>

        {{-- GRAFIK KARYAWAN --}}
        <div class="grid items-start gap-4 @4xl:grid-cols-2">
            {{-- Grafik jumlah karyawan per departemen --}}
            <section class="{{ $panel }}">
                <h2 class="text-lg font-semibold">
                    Jumlah Karyawan per Departemen
                </h2>
                <p id="emp-month" class="mt-1 text-[13px] text-slate-500"></p>

                {{-- Container grafik batang --}}
                <div class="relative mt-4 h-68 motion-safe:transition-[height] duration-300 ease-out">
                    <canvas id="emp-bars" role="img"></canvas>
                </div>

                {{-- Tombol tampilkan semua departemen --}}
                <button id="emp-toggle" type="button" aria-controls="emp-bars" aria-expanded="false" class="mt-3 {{ $btn }}">
                    Tampilkan semua departemen
                </button>
            </section>


            {{-- Grafik tren jumlah karyawan --}}
            <section class="{{ $panel }}">
                <h2 class="text-lg font-semibold">
                    Tren Jumlah Karyawan Bulanan
                </h2>
                {{-- Container grafik garis --}}
                <div class="relative mt-3 h-74">
                    <canvas
                        id="emp-trend"
                        role="img"
                    ></canvas>
                </div>

                {{-- Keterangan apabila hanya satu periode --}}
                <p id="emp-note" class="mt-3 text-[13px] text-slate-500">
                    Tren akan terlihat setelah data bulan berikutnya tersedia.
                </p>
            </section>
        </div>

        {{-- DAFTAR KARYAWAN --}}
        <section id="emp-list" class="scroll-mt-24 {{ $panel }}">
            <h2 class="text-lg font-semibold">
                Daftar Karyawan
            </h2>
            {{-- Filter tabel --}}
            <div class="mt-4 grid gap-3 text-sm font-semibold @2xl:grid-cols-2">
                {{-- Filter departemen --}}
                <label class="min-w-0">
                    Departemen
                    <select id="emp-dept" class="{{ $field }}"></select>
                </label>

                {{-- Pencarian karyawan --}}
                <label class="min-w-0">
                    Cari karyawan
                    <input id="emp-search" type="search" autocomplete="off" placeholder="Nama, nomor personel, atau jabatan" class="{{ $field }}">
                </label>
            </div>

            {{-- Informasi jumlah hasil pencarian --}}
            <p id="emp-status" role="status" aria-live="polite" class="my-3 text-[13px] text-slate-500">
                Memuat data karyawan…
            </p>

            {{-- Tabel karyawan --}}
            <div id="emp-table" class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="w-full min-w-262.5 text-left text-sm [&_td]:wrap-anywhere [&_td]:px-3 [&_td]:py-2.5 [&_th]:px-3 [&_th]:py-2.5">
                    <caption class="sr-only">
                        Daftar Karyawan
                    </caption>

                    {{-- Pengaturan lebar kolom --}}
                    <colgroup>
                        <col class="w-[10%]">
                        <col class="w-1/4">
                        <col class="w-1/4">
                        <col class="w-[27%]">
                        <col>
                    </colgroup>


                    {{-- Header tabel --}}
                    <thead class="bg-slate-100">
                        <tr>
                            <th scope="col">
                                No. Personel
                            </th>
                            <th scope="col">
                                Nama Karyawan
                            </th>
                            <th scope="col">
                                Jabatan
                            </th>
                            <th scope="col">
                                Departemen
                            </th>
                            <th scope="col">
                                Tanggal Pensiun
                            </th>
                        </tr>
                    </thead>


                    {{-- Isi tabel dari JavaScript --}}
                    <tbody id="emp-rows" class="divide-y divide-slate-200 border-t border-slate-200 [&_td:nth-child(2)]:font-medium [&_tr:hover]:bg-blue-50"></tbody>
                </table>
            </div>


            {{-- Pagination --}}
            <nav id="emp-pages" aria-label="Halaman karyawan" class="mt-4 flex justify-end gap-2">
                <button id="emp-prev" type="button" class="{{ $btn }}">
                    Sebelumnya
                </button>

                <button id="emp-next" type="button" class="{{ $btn }}">
                    Berikutnya
                </button>
            </nav>
        </section>

        <footer
            class="border-t border-slate-200 py-4 text-center text-xs text-slate-500">
            Unit of OHS PT. Semen Tonasa
        </footer>
    </div>

@endif
@endsection
