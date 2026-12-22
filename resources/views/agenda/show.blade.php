@extends('layout.master')
@section('title', $agenda->judul)

@section('content')
<div class="max-w-3xl">
    <x-breadcrumb :items="[
        'Dashboard' => route('dashboard'),
        'Agenda' => route('agenda'),
        $agenda->judul => null,
    ]" />

    <article class="mt-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold">{{ $agenda->judul }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ $agenda->jenis_kegiatan }}</p>
            </div>
            <span @class([
                'rounded-full px-3 py-1 text-xs font-semibold',
                'bg-blue-100 text-blue-700' => $agenda->status === 'terjadwal',
                'bg-red-100 text-red-700' => $agenda->status === 'batal',
                'bg-emerald-100 text-emerald-700' => $agenda->status === 'selesai',
            ])>{{ $agenda->labelStatus() }}</span>
        </div>

        <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-xs font-semibold uppercase text-slate-500">Mulai</dt>
                <dd class="mt-1">{{ $agenda->mulai_pada->timezone('Asia/Makassar')->locale('id')->translatedFormat('l, j F Y · H.i') }} WITA</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase text-slate-500">Selesai</dt>
                <dd class="mt-1">{{ $agenda->selesai_pada->timezone('Asia/Makassar')->locale('id')->translatedFormat('l, j F Y · H.i') }} WITA</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-xs font-semibold uppercase text-slate-500">Lokasi</dt>
                <dd class="mt-1">{{ $agenda->lokasi }}</dd>
            </div>
            @if ($agenda->deskripsi)
                <div class="sm:col-span-2">
                    <dt class="text-xs font-semibold uppercase text-slate-500">Deskripsi</dt>
                    <dd class="mt-1 whitespace-pre-line">{{ $agenda->deskripsi }}</dd>
                </div>
            @endif
            @if ($agenda->status === 'batal' && $agenda->alasan_pembatalan)
                <div class="sm:col-span-2">
                    <dt class="text-xs font-semibold uppercase text-slate-500">Alasan pembatalan</dt>
                    <dd class="mt-1 whitespace-pre-line">{{ $agenda->alasan_pembatalan }}</dd>
                </div>
            @endif
        </dl>

        <div class="mt-6 border-t border-slate-200 pt-4">
            <a href="{{ route('agenda') }}" class="ohs-btn">← Kembali ke Agenda</a>
        </div>
    </article>
</div>
@endsection