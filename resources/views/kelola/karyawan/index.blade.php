@extends('layout.app')
@section('title', 'Kelola Karyawan')
@section('heading', 'Jumlah karyawan per departemen')
@section('navbar-action')
    <a id="report-link" class="ohs-btn" href="{{ route('karyawan', ['periode' => $period]) }}">
        <i data-lucide="external-link" class="size-4"></i><span class="hidden sm:inline">Lihat laporan</span>
    </a>
@endsection

@section('page')
@php
    $bulan = fn ($p) => \Carbon\Carbon::parse($p.'-01')->locale('id')->translatedFormat('F Y');
    $angka = fn ($n) => number_format($n, 0, ',', '.');
    $panel = 'rounded-2xl border border-slate-200 bg-white shadow-xs';
    $input = 'mt-2 block min-w-0 w-full rounded-lg border border-slate-300 bg-white p-2.5 text-sm font-normal';
@endphp
<x-breadcrumb :items="['Dashboard' => route('dashboard'), 'Kelola Data' => null, 'Karyawan' => null]" />

@if ($errors->any())
    <div role="alert" class="mt-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
        @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
    </div>
@endif

@if ($preview)
    <section class="mt-5 {{ $panel }} overflow-hidden">
        <header class="border-b border-slate-200 p-5 sm:p-6">
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="text-lg font-semibold">Pratinjau · {{ $bulan($period) }}</h2>
                <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-medium text-blue-700">Belum disimpan</span>
            </div>
            <p class="mt-2 text-sm text-slate-600">Periksa periode dan jumlah karyawan per departemen. Pratinjau berlaku 15 menit.</p>
        </header>
        <div class="grid gap-6 p-5 sm:p-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="max-h-96 overflow-y-auto rounded-xl border border-slate-200">
                <table class="w-full text-left text-sm">
                    <thead class="sticky top-0 bg-slate-100 text-slate-600">
                        <tr><th class="p-3">Departemen</th><th class="p-3 text-right">Lama</th><th class="p-3 text-right">Baru</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach (collect($preview['departemen'])->union($departments) as $name => $value)
                            <tr>
                                <td class="p-3 wrap-anywhere">{{ $name }}</td>
                                <td class="p-3 text-right text-slate-500">{{ $departments[$name] ?? '–' }}</td>
                                <td class="p-3 text-right font-semibold">{{ $preview['departemen'][$name] ?? 0 }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <form method="POST" action="{{ route('kelola.karyawan.simpan') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $preview['token'] }}">
                <p class="text-sm text-slate-500">Total dari sheet ST</p>
                <p class="mt-1 text-3xl font-semibold">{{ $angka($preview['jumlah']) }} <span class="text-base text-slate-600">karyawan</span></p>
                <p class="mt-1 text-sm text-slate-500">{{ count($preview['departemen']) }} departemen</p>
                @if ($preview['lama'] !== null)
                    <div class="mt-5 rounded-xl bg-amber-50 p-4 text-sm text-amber-900">
                        <p class="font-semibold">Ganti data {{ $bulan($period) }}?</p>
                        <p class="my-2">Seluruh {{ $angka($preview['lama']) }} baris lama akan diganti. Baris yang tidak ada di file baru akan hilang dari bulan ini.</p>
                        <label class="flex items-start gap-2">
                            <input type="checkbox" name="ganti" value="1" class="mt-1" required>
                            Saya menyetujui penggantian ini.
                        </label>
                    </div>
                @endif
                <div class="mt-5 flex flex-wrap gap-2">
                    <button class="ohs-btn ohs-primary" type="submit">{{ $preview['lama'] ? 'Ganti data' : 'Simpan impor' }}</button>
                    <button class="ohs-btn" type="submit" formnovalidate formaction="{{ route('kelola.karyawan.batal') }}">Batal</button>
                </div>
            </form>
        </div>
    </section>
@else
    <section class="mt-5 {{ $panel }} p-5 sm:p-6">
        <div class="flex items-center gap-3">
            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-blue-50 text-blue-600">
                <i data-lucide="upload" class="size-5"></i>
            </span>
            <div>
                <h2 class="text-lg font-semibold">Impor Excel bulanan</h2>
                <p class="text-sm text-slate-500">Gunakan sheet ST untuk karyawan tetap dan kontrak PT Semen Tonasa.</p>
            </div>
        </div>
        <form class="mt-5 grid items-end gap-4 md:grid-cols-[13rem_minmax(0,1fr)_auto]" method="POST"
            enctype="multipart/form-data" action="{{ route('kelola.karyawan.periksa') }}">
            @csrf
            <label class="min-w-0 text-sm font-medium">Periode data
                <input class="{{ $input }}" type="month" name="periode" min="2000-01" max="2099-12"
                    value="{{ is_string(old('periode')) ? old('periode') : now('Asia/Makassar')->format('Y-m') }}" required>
            </label>
            <label class="min-w-0 text-sm font-medium">File Excel (.xlsx)
                <input class="{{ $input }} file:mr-3 file:font-medium file:text-blue-700" type="file" name="file" accept=".xlsx" required>
            </label>
            <button class="ohs-btn ohs-primary" type="submit"><i data-lucide="eye" class="size-4"></i>Periksa file</button>
        </form>
        <details class="mt-4 text-sm leading-6 text-slate-600">
            <summary class="cursor-pointer font-medium text-blue-700">Ketentuan file · Maksimal 5 MB</summary>
            <p class="mt-2">B Pers.No. · E Personnel Number · F Position · J TXT_DEPT · R Date</p>
            <p>Gunakan satu baris per nomor personel. Simpan nomor sebagai teks untuk menjaga nol di depan. Tanggal pensiun boleh kosong.</p>
            <p>Pastikan sheet ST tidak memuat vendor. Hanya Admin dan Super Admin yang dapat mengganti data periode yang sudah ada.</p>
        </details>
    </section>

    <section id="kelola" data-filter="departemen" class="mt-5 scroll-mt-24 {{ $panel }} overflow-hidden">
        <header class="flex flex-wrap items-center justify-between gap-4 p-5 sm:p-6">
            <div>
                <h2 class="text-lg font-semibold">Karyawan per departemen</h2>
                @if ($current)
                    <p class="mt-1 text-sm text-slate-500">{{ $angka($current->jumlah) }} karyawan · {{ $departments->count() }} departemen</p>
                @endif
            </div>
            @if ($current)
                <form class="flex flex-wrap items-end gap-2 text-sm" method="GET">
                    <label>Periode tersimpan
                        <select class="{{ $input }}" name="periode">
                            @foreach ($periods as $key => $row)
                                <option value="{{ $key }}" @selected($period === $key)>{{ $bulan($key) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button class="ohs-btn">Tampilkan</button>
                </form>
            @endif
        </header>
        <x-kelola-table :columns="['Departemen', 'Jumlah karyawan', 'Persentase']" placeholder="Cari departemen">
            @foreach ($departments as $name => $total)
                <tr>
                    <td>{{ $name }}</td>
                    <td>{{ $angka($total) }}</td>
                    <td>{{ number_format(100 * $total / $current->jumlah, 1, ',', '.') }}%</td>
                    <td><a href="{{ route('karyawan', ['periode' => $period, 'departemen' => $name]) }}">Lihat daftar <i data-lucide="chevron-right"></i></a></td>
                </tr>
            @endforeach
        </x-kelola-table>
    </section>
@endif
@endsection
