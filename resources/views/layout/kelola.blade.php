@extends('layout.app')

@section('title', 'Kelola Data '.$label)

@section('page')
<div id="kelola" data-filter="{{ $filterKey ?? '' }}" class="scroll-mt-24 space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-breadcrumb :items="['Dashboard' => route('dashboard'), 'Kelola Data' => null, 'Data '.$label => null]" />
        <a id="report-link" href="{{ $reportUrl }}" class="ohs-btn">
            <i data-lucide="arrow-up-right" class="size-4"></i>Lihat Laporan
        </a>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <header class="flex flex-wrap items-center justify-between gap-4 p-4 sm:p-6">
            <div class="flex items-start gap-3">
                <span class="hidden size-11 shrink-0 place-items-center rounded-xl bg-blue-50 text-blue-600 sm:grid">
                    <i data-lucide="{{ $icon }}" class="size-5"></i>
                </span>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-lg font-semibold">@yield('heading')</h2>
                        <span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-800">Pratinjau</span>
                    </div>
                    <p class="mt-1 text-sm text-slate-500">@yield('description')</p>
                </div>
            </div>
            <button class="ohs-btn ohs-primary" type="button" data-open="entry-panel">
                <i data-lucide="{{ $import ? 'upload' : 'plus' }}" class="size-4"></i>{{ $action }}
            </button>
        </header>
        @yield('content')
    </section>
    <p class="flex items-start gap-2 text-[13px] text-slate-500">
        <i data-lucide="info" class="size-4 shrink-0"></i>Mode pratinjau. Perubahan dan file tidak dikirim atau disimpan.
    </p>
</div>
@endsection

@push('dialogs')
<x-drawer id="entry-panel" :title="$label === 'Dokumen' ? $action : $action.' · '.$label">
    <form id="entry-form" method="dialog" class="grid gap-5">
        <p class="rounded-lg bg-blue-50 p-3 text-sm text-blue-900">Gunakan data contoh. Form ini hanya untuk pratinjau.</p>
        @if ($import)
            <label>Periode data
                <input type="month" name="periode" required value="2026-09">
            </label>
            <label>File Excel (.xlsx)
                <input type="file" name="file" required accept=".xlsx">
            </label>
            <p class="text-sm text-slate-500">Hanya nama file dan periode yang ditampilkan. Isi berkas belum diperiksa.</p>
        @else
            @yield('fields')
        @endif
        <output id="entry-summary" hidden class="wrap-anywhere rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm whitespace-pre-line text-blue-950"></output>
    </form>
    <x-slot:footer>
        <button type="button" class="ohs-btn" data-dismiss>Tutup</button>
        <button type="submit" form="entry-form" class="ohs-btn ohs-primary">Lihat pratinjau</button>
    </x-slot:footer>
</x-drawer>
<x-confirm-modal id="discard-entry" title="Buang isian?" confirm="Buang isian" cancel="Lanjutkan">
    Menutup panel akan mengosongkan isian pratinjau ini. Data laporan tetap sama.
</x-confirm-modal>
@endpush
