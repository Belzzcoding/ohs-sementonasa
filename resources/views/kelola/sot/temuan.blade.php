@extends('layout.app')
@section('title', 'Tindak Lanjut SOT')
@section('page')
@php
    $periode = $bulan->periode;
    $lengkap = $jumlah === $bulan->tidak_aman;
    $edit = $lengkap && !$bulan->terkunci;
    $input = 'mt-1.5 w-full truncate rounded-lg border border-slate-300 bg-white p-2.5 text-sm font-normal focus:border-blue-500 focus:outline-2 focus:outline-blue-100';
    $status = ['Belum ditindaklanjuti', 'Sudah ditindaklanjuti'];
@endphp
<x-breadcrumb :items="['Data SOT' => route('kelola.sot.index', compact('periode')), 'Tindak lanjut' => null]" />
<section class="mt-5 rounded-2xl border border-slate-200 bg-white shadow-xs">
    <header class="flex flex-wrap items-center justify-between gap-4 p-4 sm:p-6">
        <div>
            <h2 class="text-lg font-semibold">Temuan tidak aman · {{ \Carbon\Carbon::parse($periode.'-01')->locale('id')->translatedFormat('F Y') }}</h2>
            <p class="mt-1 text-sm text-slate-600">{{ $bulan->tidak_aman }} temuan bulan ini
                @if ($lengkap) · {{ $jumlah - $selesai }} belum · {{ $selesai }} sudah ditindaklanjuti @endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a class="ohs-btn" href="{{ route('kelola.sot.target', $periode) }}">Target</a>
            <a class="ohs-btn" href="{{ route('sot', compact('periode')) }}">Lihat laporan</a>
        </div>
    </header>
    @if ($errors->any())<p role="alert" class="mx-4 mb-4 text-sm text-red-700">{{ $errors->first() }}</p>@endif
    @if (!$lengkap)
        <p class="border-t border-slate-200 p-5 text-sm text-amber-900">Rincian belum tersedia. Minta Admin memeriksa dan mengimpor ulang file asli saat periode terbuka.</p>
    @elseif (!$jumlah)
        <p class="border-t border-slate-200 p-5 text-sm text-slate-600">Tidak ada temuan tidak aman pada periode ini.</p>
    @else
        <form method="GET" class="grid items-end gap-3 border-t border-slate-200 p-4 pt-5 text-sm font-medium sm:grid-cols-2 sm:px-6 lg:grid-cols-3">
            @foreach ($opsi as $key => $pilihan)
                <label class="min-w-0">{{ ucfirst($key) }}
                    <select name="{{ $key }}" class="{{ $input }}">
                        <option value="">Semua {{ $key }}</option>
                        @foreach ($pilihan as $nama)<option @selected(request($key) === $nama)>{{ $nama }}</option>@endforeach
                    </select>
                </label>
            @endforeach
            <label>Nomor dokumen
                <input type="search" name="dokumen" class="{{ $input }}" value="{{ request('dokumen') }}" placeholder="Cari nomor dokumen">
            </label>
            <label>Status
                <select name="status" class="{{ $input }}">
                    <option value="">Semua status</option>
                    @foreach ($status as $i => $teks)<option value="{{ $i }}" @selected(request('status') === (string) $i)>{{ $teks }}</option>@endforeach
                </select>
            </label>
            <div class="flex flex-wrap gap-2">
                <button class="ohs-btn ohs-primary">Terapkan filter</button>
                <a class="ohs-btn" href="{{ route('kelola.sot.temuan', $periode) }}">Reset</a>
            </div>
        </form>
        <form id="tindak-sot" method="POST" action="{{ route('kelola.sot.temuan.simpan', $periode) }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="versi" value="{{ $bulan->versi }}">
            <div class="flex flex-wrap items-center justify-between gap-3 border-y border-slate-200 bg-slate-50 px-4 py-3 text-sm sm:px-6">
                @if (!$edit)
                    <span class="text-amber-800">Periode terkunci. Status hanya bisa dibaca.</span>
                @elseif ($temuan->isNotEmpty())
                    <label class="flex items-center gap-2"><input type="checkbox" id="pilih-semua"> Pilih halaman ini</label>
                    <div class="flex flex-wrap items-center gap-2">
                        <span id="terpilih" aria-live="polite" class="text-slate-600"></span>
                        <select aria-label="Status baru" name="selesai" required class="max-w-full rounded-lg border border-slate-300 bg-white p-2.5">
                            <option value="">Pilih status baru</option>
                            @foreach ($status as $i => $teks)<option value="{{ $i }}">{{ $teks }}</option>@endforeach
                        </select>
                        <button class="ohs-btn ohs-primary">Simpan status</button>
                    </div>
                @endif
                <span class="text-slate-600">{{ $temuan->total() }} hasil</span>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($temuan as $row)
                    <label class="flex items-start gap-3 p-4 hover:bg-blue-50/40 sm:px-6">
                        @if ($edit)
                            <input type="checkbox" name="pilih[]" value="{{ $row->id }}" class="mt-1 size-4 shrink-0">
                        @endif
                        <span class="grid min-w-0 flex-1 gap-2 text-sm leading-6 wrap-anywhere text-slate-600 lg:grid-cols-[minmax(0,1fr)_14rem]">
                            <span>
                                <strong class="text-slate-900">{{ $row->dokumen }}</strong>
                                <span class="ml-2 text-xs">Baris {{ $row->baris }} · {{ \Carbon\Carbon::parse($row->tanggal)->format('d/m/Y') }}</span>
                                <span class="block">{{ $row->departemen }} · {{ $row->workgroup }} · {{ $row->lokasi }}</span>
                                @if ($row->bahaya)<span class="block text-slate-900">{{ $row->bahaya }}</span>@endif
                            </span>
                            <span class="lg:text-right">
                                <span @class(['inline-block rounded-full px-2.5 text-xs leading-6 font-medium', 'bg-emerald-50 text-emerald-800' => $row->selesai, 'bg-amber-50 text-amber-900' => !$row->selesai])>{{ $status[$row->selesai] }}</span>
                                @if ($row->diubah_utc)
                                    <span class="mt-1 block text-xs">{{ $row->nama_lengkap ?? 'Akun dihapus' }} · {{ \Carbon\Carbon::parse($row->diubah_utc, 'UTC')->setTimezone('Asia/Makassar')->format('d/m/Y H:i') }} WITA</span>
                                @endif
                            </span>
                        </span>
                    </label>
                @empty
                    <p class="p-6 text-center text-sm text-slate-600">Tidak ada temuan yang sesuai dengan filter.</p>
                @endforelse
            </div>
        </form>
        @if ($temuan->hasPages())<div class="border-t border-slate-200 p-4">{{ $temuan->links() }}</div>@endif
    @endif
</section>
@endsection
