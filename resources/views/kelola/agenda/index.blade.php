@extends('layout.app')
@section('title', 'Kelola Agenda')

@section('navbar-action')
    <a href="{{ route('agenda') }}" class="ohs-btn">
        <i data-lucide="external-link" class="size-4"></i>
        <span class="hidden sm:inline">Lihat Agenda</span>
    </a>
@endsection

@section('page')
@php
    $query = request()->only('q', 'status', 'page');
    $field = 'h-10 w-full min-w-0 rounded-lg border border-slate-300 bg-white px-3 text-sm focus:outline-2 focus:outline-blue-500';
    $input = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal transition-colors duration-200 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100';
@endphp

<div id="agenda-list" class="space-y-5">
    <x-breadcrumb :items="[
        'Dashboard' => route('dashboard'),
        'Kelola Data' => null,
        'Agenda' => null,
    ]" />

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <header class="flex flex-wrap items-center justify-between gap-4 p-5 sm:p-6">
            <div class="flex items-center gap-3">
                <span class="grid size-11 place-items-center rounded-xl bg-blue-50 text-blue-600">
                    <i data-lucide="calendar-days" class="size-5"></i>
                </span>
                <div>
                    <h2 class="text-lg font-semibold">Data Agenda OHS</h2>
                    <p class="mt-1 text-sm text-slate-500">Kelola jadwal kegiatan Unit OHS.</p>
                </div>
            </div>

            @can('data.create')
                <a href="{{ route('kelola.agenda.index', ['baru' => 1]) }}" class="ohs-btn ohs-primary">
                    <i data-lucide="calendar-plus" class="size-4"></i>
                    Tambah Agenda
                </a>
            @endcan
        </header>

        <form method="GET" action="{{ route('kelola.agenda.index') }}" class="grid items-end gap-4 border-y border-slate-200 bg-slate-50/60 p-5 md:grid-cols-2 xl:grid-cols-[2fr_1fr_auto]">
            <label class="grid gap-2 text-sm font-medium">
                Cari agenda
                <input type="search" name="q" value="{{ $filter['q'] ?? '' }}" placeholder="Judul, jenis, atau lokasi" maxlength="200" class="{{ $field }}">
            </label>
            <label class="grid gap-2 text-sm font-medium">
                Status
                <select name="status" class="{{ $field }}">
                    <option value="">Semua status</option>
                    @foreach (\App\Models\Agenda::STATUS as $kode => $label)
                        <option value="{{ $kode }}" @selected(($filter['status'] ?? '') === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <div class="flex gap-2">
                <button type="submit" class="ohs-btn ohs-primary">
                    <i data-lucide="search" class="size-4"></i>
                    Terapkan
                </button>
                <a href="{{ route('kelola.agenda.index') }}" class="ohs-btn">Reset</a>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full min-w-195 text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-100 text-slate-600">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Kegiatan</th>
                        <th class="px-5 py-4 font-semibold">Waktu (WITA)</th>
                        <th class="px-5 py-4 font-semibold">Lokasi</th>
                        <th class="px-5 py-4 font-semibold">Status</th>
                        <th class="px-5 py-4 font-semibold last:text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($agenda as $row)
                        <tr class="transition-colors duration-200 hover:bg-slate-50">
                            <td class="px-5 py-4">
                                <div class="font-semibold">{{ $row->judul }}</div>
                                <div class="mt-0.5 text-xs text-slate-500">{{ $row->jenis_kegiatan }}</div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                {{ $row->mulai_pada->timezone('Asia/Makassar')->locale('id')->translatedFormat('j M Y, H.i') }}
                                – {{ $row->selesai_pada->timezone('Asia/Makassar')->format('H.i') }}
                            </td>
                            <td class="px-5 py-4 text-slate-600">{{ $row->lokasi }}</td>
                            <td class="px-5 py-4">
                                <span @class([
                                    'rounded-full px-3 py-1 text-xs font-semibold',
                                    'bg-blue-100 text-blue-700' => $row->status === 'terjadwal',
                                    'bg-red-100 text-red-700' => $row->status === 'batal',
                                    'bg-emerald-100 text-emerald-700' => $row->status === 'selesai',
                                ])>{{ $row->labelStatus() }}</span>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap items-center justify-end gap-3">
                                    @if ($row->bisaDiubah())
                                        @can('data.update')
                                            <a href="{{ route('kelola.agenda.index', $query + ['edit' => $row->getKey()]) }}"
                                                class="font-medium text-blue-600 hover:underline">Edit</a>

                                            <form method="POST" data-agenda-confirm
                                                data-judul="{{ $row->judul }}"
                                                action="{{ route('kelola.agenda.selesai', $row) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="font-medium text-emerald-600 hover:underline">
                                                    Selesaikan
                                                </button>
                                            </form>

                                            <button type="button" data-batal-agenda
                                                data-url="{{ route('kelola.agenda.batalkan', $row) }}"
                                                data-judul="{{ $row->judul }}"
                                                class="font-medium text-amber-600 hover:underline">
                                                Batalkan
                                            </button>
                                        @endcan
                                    @else
                                        <span class="text-xs text-slate-400">Tidak dapat diubah</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-slate-500">
                                <i data-lucide="calendar-days" class="mx-auto mb-3 size-9 text-slate-300"></i>
                                Belum ada agenda yang cocok.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <footer class="flex flex-wrap items-center justify-between gap-4 border-t border-slate-200 p-5 text-sm text-slate-500">
            <span>
                Menampilkan {{ $agenda->firstItem() ?? 0 }}–{{ $agenda->lastItem() ?? 0 }}
                dari {{ $agenda->total() }} agenda
            </span>
            <div class="flex gap-2">
                @if ($agenda->previousPageUrl())
                    <a href="{{ $agenda->previousPageUrl() }}" class="ohs-btn">Sebelumnya</a>
                @endif
                @if ($agenda->nextPageUrl())
                    <a href="{{ $agenda->nextPageUrl() }}" class="ohs-btn">Berikutnya</a>
                @endif
            </div>
        </footer>
    </section>
</div>
@endsection

@push('dialogs')
    <x-confirm-modal id="agenda-confirm" title="Selesaikan agenda?" confirm="Selesaikan">
        <strong id="agenda-target"></strong> akan ditandai selesai.
    </x-confirm-modal>

    <dialog id="agenda-batal"
        class="m-auto w-full max-w-md rounded-2xl p-6 shadow-xl backdrop:bg-slate-950/40">
        <h2 class="text-lg font-semibold">Batalkan agenda?</h2>
        <p class="mt-2 text-sm text-slate-600">
            Agenda <strong id="agenda-batal-target"></strong> akan ditandai dibatalkan.
        </p>
        <form id="agenda-batal-form" method="POST" class="mt-4 grid gap-3">
            @csrf
            @method('PATCH')
            <label class="grid gap-1 text-sm font-medium">
                Alasan pembatalan
                <textarea name="alasan_pembatalan" rows="3" required minlength="5" maxlength="500"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
                    placeholder="Tulis alasan pembatalan..."></textarea>
            </label>
            <div class="mt-3 flex justify-end gap-2">
                <button type="button" class="ohs-btn" data-dismiss>Batal</button>
                <button type="submit" class="ohs-btn bg-red-600 text-white hover:bg-red-700">
                    Batalkan Agenda
                </button>
            </div>
        </form>
    </dialog>

    @if ($item->exists || request()->boolean('baru'))
        @php
            $mulaiValue = old('mulai_pada', $item->exists ? $item->mulai_pada->timezone('Asia/Makassar')->format('Y-m-d\TH:i') : '');
            $selesaiValue = old('selesai_pada', $item->exists ? $item->selesai_pada->timezone('Asia/Makassar')->format('Y-m-d\TH:i') : '');
        @endphp

        <x-drawer id="agenda-panel" :title="$item->exists ? 'Edit Agenda' : 'Tambah Agenda'"
            :data-back="route('kelola.agenda.index', $query)">
            <form id="agenda-form" method="POST" class="grid gap-5"
                action="{{ $item->exists ? route('kelola.agenda.update', $item) : route('kelola.agenda.store') }}">
                @csrf
                @if ($item->exists)
                    @method('PUT')
                @endif

                @if ($errors->any())
                    <ul role="alert" class="grid gap-1 rounded-lg bg-red-50 p-3 text-sm text-red-700">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif

                <label class="grid gap-2 text-sm font-medium">
                    Judul kegiatan
                    <input type="text" name="judul" class="{{ $input }}"
                        value="{{ old('judul', $item->judul) }}" maxlength="200" required>
                </label>

                <label class="grid gap-2 text-sm font-medium">
                    Jenis kegiatan
                    <select name="jenis_kegiatan" class="{{ $input }}" required>
                        <option value="">Pilih jenis</option>
                        @foreach (\App\Models\Agenda::JENIS as $j)
                            <option value="{{ $j }}" @selected(old('jenis_kegiatan', $item->jenis_kegiatan) === $j)>{{ $j }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="grid gap-2 text-sm font-medium">
                    Deskripsi
                    <textarea name="deskripsi" rows="3" class="{{ $input }}" maxlength="2000"
                        placeholder="Deskripsi singkat kegiatan">{{ old('deskripsi', $item->deskripsi) }}</textarea>
                </label>

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="grid gap-2 text-sm font-medium">
                        Waktu mulai (WITA)
                        <input type="datetime-local" name="mulai_pada" class="{{ $input }}"
                            value="{{ $mulaiValue }}" required>
                    </label>
                    <label class="grid gap-2 text-sm font-medium">
                        Waktu selesai (WITA)
                        <input type="datetime-local" name="selesai_pada" class="{{ $input }}"
                            value="{{ $selesaiValue }}" required>
                    </label>
                </div>

                <label class="grid gap-2 text-sm font-medium">
                    Lokasi
                    <input type="text" name="lokasi" class="{{ $input }}"
                        value="{{ old('lokasi', $item->lokasi) }}" maxlength="255" required>
                </label>

                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="abaikan_benturan" value="1" @checked(old('abaikan_benturan'))>
                    Tetap simpan meski ada benturan jadwal di lokasi yang sama
                </label>
            </form>

            <x-slot:footer>
                <button type="button" class="ohs-btn" data-dismiss>Batal</button>
                <button type="submit" form="agenda-form" class="ohs-btn ohs-primary">
                    <i data-lucide="save" class="size-4"></i>
                    {{ $item->exists ? 'Simpan Perubahan' : 'Simpan Agenda' }}
                </button>
            </x-slot:footer>
        </x-drawer>
    @endif
@endpush