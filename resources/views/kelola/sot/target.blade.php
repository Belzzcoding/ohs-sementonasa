@extends('layout.app')
@section('title', 'Target Pengamat')
@section('page')
<x-breadcrumb :items="['Data SOT' => route('kelola.sot.index', ['periode' => $bulan->periode]), 'Target pengamat' => null]" />
<form method="POST" action="{{ route('kelola.sot.target.simpan', $bulan->periode) }}" class="mx-auto mt-5 max-w-5xl rounded-2xl border border-slate-200 bg-white p-4 shadow-xs sm:p-6">
    @csrf
    @method('PUT')
    <input type="hidden" name="versi" value="{{ $bulan->versi }}">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-4">
        <h2 class="text-xl font-semibold">{{ \Carbon\Carbon::parse($bulan->periode.'-01')->locale('id')->translatedFormat('F Y') }}</h2>
        <a class="ohs-btn" href="{{ route('sot', ['periode' => $bulan->periode]) }}">Lihat laporan</a>
    </div>
    @if ($errors->any())<p role="alert" class="mb-4 text-sm text-red-700">{{ $errors->first() }}</p>@endif
    @if ($bulan->terkunci)
        <p class="mb-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-900">Periode terkunci. Target hanya bisa dibaca.</p>
    @endif
    <x-target-sot :aktual="$aktual" :target="$target" :unik="$bulan->aktual" :perusahaan="$bulan->target_perusahaan" :terkunci="$bulan->terkunci" />
    <div class="mt-6 flex flex-wrap justify-end gap-2 border-t border-slate-200 pt-4">
        <a class="ohs-btn" href="{{ route('kelola.sot.index', ['periode' => $bulan->periode]) }}">Kembali</a>
        @unless ($bulan->terkunci)<button class="ohs-btn ohs-primary">Simpan target</button>@endunless
    </div>
</form>
@endsection
