@extends('layout.app')
@section('title', 'Kelola SOT')

@section('navbar-action')
    <a id="report-link" class="ohs-btn" href="{{ route('sot', request()->only(['periode','lokasi','departemen','workgroup'])) }}">
        <i data-lucide="external-link" class="size-4"></i><span class="hidden sm:inline">Lihat laporan</span>
    </a>
@endsection

@section('page')
@php
    $bulan = fn ($p) => \Carbon\Carbon::parse($p.'-01')->locale('id')->translatedFormat('F Y');
    $n = fn ($v) => number_format($v, 0, ',', '.');
    $panel = 'mt-5 min-w-0 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs';
    $periode = old('periode', request('periode'));
@endphp
<x-breadcrumb :items="['Dashboard' => route('dashboard'), 'Kelola Data' => null, 'SOT' => null]" />

@if ($errors->any())
    <div role="alert" class="mt-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
        <h2 class="mb-1 font-semibold">Impor belum disimpan</h2>
        @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
    </div>
@endif

@if ($preview)
    @php
        $lama = $preview['lama'];
        $baru = $preview['baru'];
        $dampak = $preview['dampak'];
        $total = $baru['aman'] + $baru['tidak_aman'];
    @endphp
    <section class="{{ $panel }}">
        <header class="border-b border-slate-200 p-5 sm:p-6">
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="text-lg font-semibold">Pratinjau SOT · {{ $bulan($preview['periode']) }}</h2>
                <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-medium text-blue-700">Belum disimpan</span>
            </div>
            <p class="mt-2 text-sm text-slate-600">{{ $preview['departemen'] }} departemen · {{ $preview['workgroup'] }} workgroup · {{ $preview['lokasi'] }} lokasi</p>
        </header>
        <div class="grid gap-6 p-5 sm:p-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div>
                <div class="overflow-hidden rounded-xl border border-slate-200">
                    <table class="w-full text-right text-sm">
                        <thead class="bg-slate-50 text-slate-600">
                            <tr><th class="p-3 text-left">Indikator</th><th class="p-3">Lama</th><th class="p-3">Baru</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach (['aktual' => 'Nama pengamat unik', 'aman' => 'Observasi aman', 'tidak_aman' => 'Observasi tidak aman'] as $key => $label)
                                <tr>
                                    <td class="p-3 text-left">{{ $label }}</td>
                                    <td class="p-3 text-slate-500">{{ $lama ? $n($lama[$key]) : '–' }}</td>
                                    <td class="p-3 font-semibold">{{ $n($baru[$key]) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($preview['jumlahDepartemen'] !== $baru['aktual'])
                    <p class="mt-4 rounded-lg bg-blue-50 p-3 text-sm leading-6 text-blue-900">
                        Jumlah per departemen mencapai {{ $n($preview['jumlahDepartemen']) }} karena beberapa nama muncul di lebih dari satu departemen.
                        Pada tingkat perusahaan, setiap nama dihitung sekali.
                    </p>
                @endif
            </div>
            <div>
                <p class="text-sm text-slate-600">Total observasi</p>
                <p class="my-1 text-3xl font-semibold">{{ $n($total) }} <span class="text-base text-slate-600">temuan</span></p>
                <p class="text-sm text-slate-600">{{ $n($total - $baru['to']) }} SOT · {{ $n($baru['to']) }} TO</p>
                <p class="mt-3 text-sm text-slate-600">{{ $n($dampak['baru']) }} temuan mulai dengan status <b>Belum ditindaklanjuti</b>.</p>
                @if ($lama)
                    <p class="mt-2 text-sm">{{ $dampak['cocok'] }} cocok, termasuk {{ $dampak['selesai'] }} yang sudah ditindaklanjuti.</p>
                @endif
            </div>
        </div>
        <form method="POST" action="{{ route('kelola.sot.simpan') }}" class="border-t border-slate-200 p-4 sm:p-6">
            @csrf
            <input type="hidden" name="token" value="{{ $preview['token'] }}">
            <x-target-sot :aktual="$preview['aktual']" :target="$preview['target']" :unik="$baru['aktual']" :perusahaan="$lama['target_perusahaan'] ?? null" />
            @if ($lama)
                <div class="mt-4 rounded-xl bg-amber-50 p-4 text-sm text-amber-900">
                    <p>Seluruh rekap lama untuk {{ $bulan($preview['periode']) }} ({{ $n($lama['aman'] + $lama['tidak_aman']) }} temuan) akan diganti.</p>
                    @if ($preview['tinjau'])
                        <p class="mt-2">{{ $dampak['lepas'] }} temuan lama tidak cocok secara unik. {{ $dampak['hilang'] }} status selesai tidak akan dibawa.</p>
                        @if ($preview['hilang'])
                            <p class="mt-2">Departemen bertarget di luar file baru · {{ implode(', ', $preview['hilang']) }}. Periksa kemungkinan perubahan nama.</p>
                        @endif
                        <label class="mt-3 flex items-start gap-2 font-medium">
                            <input type="checkbox" name="tinjau" value="1" class="mt-1" required>
                            Saya sudah meninjau dampak terhadap target dan status tindak lanjut.
                        </label>
                    @endif
                    <label class="mt-3 flex items-start gap-2 font-medium">
                        <input type="checkbox" name="ganti" value="1" class="mt-1" required>
                        Saya setuju mengganti data. Setelah disimpan, data lama bulan ini tidak dapat dipulihkan melalui aplikasi.
                    </label>
                </div>
            @endif
            <div class="mt-5 flex flex-wrap gap-2">
                <button class="ohs-btn ohs-primary" type="submit">{{ $lama ? 'Ganti data' : 'Simpan impor' }}</button>
                <button class="ohs-btn" type="submit" formnovalidate formaction="{{ route('kelola.sot.batal') }}">Batal</button>
            </div>
            <p class="mt-3 text-xs text-slate-500">Pratinjau berlaku 15 menit.</p>
        </form>
    </section>
@else
    <section class="{{ $panel }} p-5 sm:p-6">
        <div class="flex items-center gap-3">
            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-blue-50 text-blue-600"><i data-lucide="upload" class="size-5"></i></span>
            <div>
                <h2 class="text-lg font-semibold">Impor temuan SOT</h2>
                <p class="text-sm text-slate-500">Gunakan satu file ekspor Visible Safety Leadership untuk satu bulan observasi.</p>
            </div>
        </div>
        <x-impor-bulanan modul="sot" :status="$status" />
        <details class="mt-4 text-sm leading-6 text-slate-600">
            <summary class="cursor-pointer font-medium text-blue-700">Ketentuan file · Maksimal 5 MB</summary>
            <p class="mt-2">Satu sheet dengan header di baris pertama dan maksimal 10.000 baris. Pertahankan susunan kolom ekspor.</p>
            <p>Periode mengikuti Tanggal Observasi. Baris SOT dan TO dihitung. Nama Observer digunakan untuk menghitung pengamat unik.</p>
            <p>Hanya Admin dan Super Admin yang dapat mengganti rekap bulan tersimpan.</p>
        </details>
    </section>

    <section class="{{ $panel }}">
        <header class="flex flex-wrap items-center justify-between gap-2 p-5 sm:p-6">
            <h2 class="text-lg font-semibold">Rekap SOT bulanan</h2>
            <span class="text-sm text-slate-500">{{ $riwayat->total() }} periode tersimpan</span>
        </header>
        @if ($riwayat->isEmpty())
            <p class="border-t border-slate-200 p-6 text-center text-sm text-slate-500">Belum ada rekap SOT. Pilih periode dan periksa file pertama.</p>
        @else
            <table id="kelola-table" class="w-full text-left text-sm">
                <thead class="border-y border-slate-200 bg-slate-50 text-[13px] text-slate-600 max-md:sr-only">
                    <tr>
                        @foreach (['Periode','Pengamat','Aman','Tidak aman','Total observasi','Versi','Aksi'] as $label)
                            <th scope="col" class="last:text-right">{{ $label }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($riwayat as $row)
                        <tr @class(['bg-blue-50/50' => $periode === $row->periode])>
                            <td>{{ $bulan($row->periode) }}
                                @if ($status->get($row->periode))
                                    <span class="block text-xs font-medium text-amber-800">Terkunci</span>
                                @endif
                            </td>
                            <td data-label="Pengamat">{{ $n($row->aktual) }}</td>
                            <td data-label="Aman">{{ $n($row->aman) }}</td>
                            <td data-label="Tidak aman" class="text-red-700">{{ $n($row->tidak_aman) }}</td>
                            <td data-label="Total observasi" class="font-semibold">{{ $n($row->aman + $row->tidak_aman) }}</td>
                            <td data-label="Versi">{{ $row->versi }}</td>
                            <td><div class="flex flex-wrap justify-end gap-x-4 gap-y-2">
                                @can('data.update')
                                    <a href="{{ route('kelola.sot.target', $row->periode) }}">Target</a>
                                    <a href="{{ route('kelola.sot.temuan', $row->periode) }}">Tindak lanjut</a>
                                @endcan
                                <a href="{{ route('sot', ['periode' => $row->periode]) }}">Laporan <i data-lucide="chevron-right"></i></a>
                            </div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if ($riwayat->hasPages())<div class="p-4">{{ $riwayat->links() }}</div>@endif
        @endif
    </section>
@endif
@endsection
