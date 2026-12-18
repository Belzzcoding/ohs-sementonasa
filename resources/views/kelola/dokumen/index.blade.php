@extends('layout.app')
@section('title', 'Kelola Dokumen')

@section('navbar-action')
    <a href="{{ route('dokumen', request()->only('grup')) }}" class="ohs-btn">
        <i data-lucide="external-link" class="size-4"></i>
        <span class="hidden sm:inline">Lihat Laporan</span>
    </a>
@endsection

@section('page')
@php
    $query = request()->only('q', 'grup', 'status', 'page');
    $field = 'h-10 w-full min-w-0 rounded-lg border border-slate-300 bg-white px-3 text-sm focus:outline-2 focus:outline-blue-500';
    $action = $arsip ? 'Pulihkan' : 'Arsipkan';
@endphp

<div id="dokumen-list" class="space-y-5">
    <x-breadcrumb :items="[
        'Dashboard' => route('dashboard'),
        'Kelola Data' => null,
        'Dokumen' => null,
    ]" />

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        {{-- Header --}}
        <header class="flex flex-wrap items-center justify-between gap-4 p-5 sm:p-6">
            <div class="flex items-center gap-3">
                <span class="grid size-11 place-items-center rounded-xl bg-blue-50 text-blue-600">
                    <i data-lucide="folder-open" class="size-5"></i>
                </span>

                <div>
                    <h2 class="text-lg font-semibold">
                        {{ $arsip ? 'Arsip Dokumen' : 'Data Dokumen OHS' }}
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        Kelola katalog dan tautan dokumen Unit OHS.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                @can('data.restore')
                    <a href="{{ route('kelola.dokumen.index', [
                        'status' => $arsip ? 'aktif' : 'arsip'
                    ]) }}" class="ohs-btn">

                        <i data-lucide="{{ $arsip ? 'folder-open' : 'archive' }}" class="size-4"></i>

                        {{ $arsip ? 'Dokumen Aktif' : 'Arsip' }}
                    </a>
                @endcan

                @can('data.create')
                    @unless ($arsip)
                        <a href="{{ route('kelola.dokumen.index', [
                            'baru' => 1
                        ]) }}" class="ohs-btn ohs-primary">

                            <i data-lucide="plus" class="size-4"></i>
                            Tambah Dokumen
                        </a>
                    @endunless
                @endcan
            </div>
        </header>

        {{-- Filter --}}
        <form method="GET" action="{{ route('kelola.dokumen.index') }}" class="grid items-end gap-4 border-y border-slate-200 bg-slate-50/60 p-5 md:grid-cols-2 xl:grid-cols-[2fr_1fr_auto]">
            @if ($arsip)
                <input type="hidden" name="status" value="arsip">
            @endif
            <label class="grid gap-2 text-sm font-medium">
                Cari dokumen
                <input type="search" name="q" value="{{ $filter['q'] ?? '' }}" placeholder="Judul atau deskripsi dokumen" maxlength="150" class="{{ $field }}">
            </label>

            <label class="grid gap-2 text-sm font-medium">
                Grup
                <select name="grup" class="{{ $field }}">
                    <option value="">Semua grup</option>
                    @foreach ($grup as $namaGrup)
                        <option value="{{ $namaGrup }}"
                            @selected(($filter['grup'] ?? '') === $namaGrup)>
                            {{ $namaGrup }}
                        </option>
                    @endforeach
                </select>
            </label>

            <div class="flex gap-2">
                <button type="submit" class="ohs-btn ohs-primary">
                    <i data-lucide="search" class="size-4"></i>
                    Terapkan
                </button>

                <a href="{{ route('kelola.dokumen.index',
                    $arsip ? ['status' => 'arsip'] : []
                ) }}" class="ohs-btn">
                    Reset
                </a>
            </div>
        </form>

        {{-- Tabel --}}
        <div class="overflow-x-auto">
            <table class="w-full min-w-195 text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-100 text-slate-600">
                    <tr>
                        @foreach ([
                            'Dokumen',
                            'Grup',
                            'Diperbarui',
                            'Aksi'
                        ] as $heading)

                            <th class="px-5 py-4 font-semibold last:text-right">
                                {{ $heading }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($dokumen as $row)
                        <tr class="transition-colors duration-200 hover:bg-slate-50">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-blue-50 text-blue-600">
                                        <i data-doc-icon="{{ $row->ikon }}" class="size-5"></i>
                                    </span>

                                    <div class="max-w-md">
                                        @if ($row::tautanValid($row->url))
                                            <a href="{{ $row->url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 font-semibold text-slate-900 hover:text-blue-600">
                                                {{ $row->judul }}
                                                <i data-lucide="external-link" class="size-3.5"></i>
                                            </a>
                                        @else
                                            <span class="font-semibold">{{ $row->judul }}</span>
                                            <p class="text-xs text-amber-800">Perbarui tautan ke HTTPS.</p>
                                        @endif
                                        <p class="mt-1 text-xs text-slate-500">
                                            {{ $row->deskripsi ?: '–' }}
                                        </p>
                                    </div>
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <span class="inline-block rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">
                                    {{ $row->grup }}
                                </span>
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-slate-500">
                                {{ $row->updated_at
                                    ->timezone('Asia/Makassar')
                                    ->locale('id')
                                    ->translatedFormat('j M Y, H.i') }}
                            </td>

                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-3">
                                    @unless ($arsip)
                                        @can('data.update')
                                            <a href="{{ route(
                                                'kelola.dokumen.index',
                                                $query + ['edit' => $row->getKey()]
                                            ) }}" class="font-medium text-blue-600 hover:underline">
                                                Edit
                                            </a>
                                        @endcan
                                    @endunless

                                    @can($arsip ? 'data.restore' : 'data.delete')
                                        <form method="POST" data-dokumen-confirm data-judul="{{ $row->judul }}" action="{{ route(
                                        $arsip ? 'kelola.dokumen.restore' : 'kelola.dokumen.destroy', $row) }}">
                                            @csrf
                                            @method($arsip ? 'PATCH' : 'DELETE')
                                            <button type="submit"
                                                @class([
                                                    'font-medium hover:underline',
                                                    'text-red-600' => ! $arsip,
                                                    'text-emerald-600' => $arsip,
                                                ])>
                                                {{ $action }}
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-12 text-center text-slate-500">
                                <i data-lucide="folder-open" class="mx-auto mb-3 size-9 text-slate-300"></i>
                                Tidak ada dokumen yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <footer class="flex flex-wrap items-center justify-between gap-4 border-t border-slate-200 p-5 text-sm text-slate-500">
            <span>
                Menampilkan {{ $dokumen->firstItem() ?? 0 }}–{{ $dokumen->lastItem() ?? 0 }}
                dari {{ $dokumen->total() }} dokumen
            </span>
            <div class="flex gap-2">
                @if ($dokumen->previousPageUrl())
                    <a href="{{ $dokumen->previousPageUrl() }}" class="ohs-btn">
                        Sebelumnya
                    </a>
                @endif
                @if ($dokumen->nextPageUrl())
                    <a href="{{ $dokumen->nextPageUrl() }}" class="ohs-btn">
                        Berikutnya
                    </a>
                @endif
            </div>
        </footer>
    </section>
</div>
@endsection

{{-- Form slide tambah dan edit dokumen --}}
@push('dialogs')
<x-confirm-modal id="dokumen-confirm" :title="$action . ' dokumen?'" :confirm="$action">
    <strong id="dokumen-target"></strong>
    {{ $arsip
        ? 'akan ditampilkan kembali di katalog dokumen.'
        : 'akan disembunyikan dari katalog dan dipindahkan ke arsip.'
    }}
</x-confirm-modal>

@if ($item->exists || request()->boolean('baru'))
    @php
        $icons = [
            'file-text' => 'Dokumen',
            'clipboard-check' => 'Inspeksi',
            'book-text' => 'Buku',
            'folder-open' => 'Folder',
            'users' => 'Pengguna',
            'shield-check' => 'Keselamatan',
            'graduation-cap' => 'Pelatihan',
            'hard-hat' => 'Kontraktor',
            'siren' => 'Darurat',
            'map' => 'Peta',
            'award' => 'Penghargaan',
            'chart-column' => 'Laporan',
            'building-2' => 'Organisasi',
            'file-spreadsheet' => 'Spreadsheet',
            'briefcase-business' => 'Pekerjaan',
        ];

        $selectedIcon = old('ikon', $item->ikon ?? 'file-text');

        if (is_string($selectedIcon) && !isset($icons[$selectedIcon])) {
            $icons[$selectedIcon] = $selectedIcon;
        }

        $input = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal transition-colors duration-200   focus:border-blue-500 focus:outline-none   focus:ring-2 focus:ring-blue-100';
    @endphp

    <x-drawer id="dokumen-panel" :title="$item->exists ? 'Edit Dokumen' : 'Tambah Dokumen'" :data-back="route('kelola.dokumen.index', $query)">
        <form id="dokumen-form" method="POST" class="grid gap-5" action="{{ $item->exists ? route('kelola.dokumen.update', $item) : route('kelola.dokumen.store')}}">
            @csrf
            @if ($item->exists)
                @method('PUT')
            @endif

            @if ($errors->any())
                <ul role="alert"
                    class="grid gap-1 rounded-lg bg-red-50 p-3 text-sm text-red-700">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif

            <label class="grid gap-2 text-sm font-medium">
                Judul dokumen
                <input type="text" name="judul" class="{{ $input }}" value="{{ old('judul', $item->judul) }}" placeholder="Contoh: Form Inspeksi Damkar" maxlength="150" required>
            </label>

            <label class="grid gap-2 text-sm font-medium">
                Grup dokumen
                <input type="text" name="grup" list="daftar-grup" class="{{ $input }}" value="{{ old('grup', $item->grup) }}" placeholder="Pilih atau ketik grup baru" maxlength="100" required>
                <datalist id="daftar-grup">
                    @foreach ($grup as $namaGrup)
                        <option value="{{ $namaGrup }}"></option>
                    @endforeach
                </datalist>

                <span class="text-xs font-normal text-slate-500">
                    Pilih grup yang tersedia atau masukkan nama grup baru.
                </span>
            </label>

            <label class="grid gap-2 text-sm font-medium">
                Deskripsi
                <textarea name="deskripsi" rows="3" class="{{ $input }}" maxlength="500" placeholder="Deskripsi singkat dokumen">{{ old('deskripsi', $item->deskripsi) }}</textarea>
            </label>

            <label class="grid gap-2 text-sm font-medium">
                Link dokumen
                <input type="url" name="url" class="{{ $input }}" value="{{ old('url', $item->url) }}" placeholder="https://..." maxlength="2048" required>
                <span class="text-xs font-normal text-slate-500">
                    Gunakan HTTPS dan periksa hak akses dokumen.
                </span>
            </label>

            <label class="grid gap-2 text-sm font-medium">
                Ikon dokumen
                <select name="ikon" class="{{ $input }}" required>
                    @foreach ($icons as $value => $label)
                        <option value="{{ $value }}"
                            @selected($selectedIcon === $value)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </label>
        </form>

        <x-slot:footer>
            <button type="button" class="ohs-btn" data-dismiss>
                Batal
            </button>

            <button type="submit" form="dokumen-form" class="ohs-btn ohs-primary">
                <i data-lucide="save" class="size-4"></i>
                {{ $item->exists ? 'Simpan Perubahan' : 'Simpan Dokumen' }}
            </button>
        </x-slot:footer>
    </x-drawer>
@endif
@endpush
