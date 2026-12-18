@props(['modul', 'status'])
@php
    $periode = old('periode', request('periode'));
    $input = 'mt-2 block min-w-0 w-full rounded-lg border border-slate-300 bg-white p-2.5 text-sm font-normal disabled:bg-slate-100';
@endphp

<form id="impor-bulanan" class="mt-5 grid items-end gap-4 md:grid-cols-[13rem_minmax(0,1fr)_auto]" method="POST"
    data-status="{{ $status->toJson() }}" data-ganti="{{ auth()->user()->can($modul.'.replace') ? '1' : '0' }}"
    enctype="multipart/form-data" action="{{ route('kelola.'.$modul.'.periksa') }}">
    @csrf
    <label class="min-w-0 text-sm font-medium">{{ $modul === 'sot' ? 'Periode observasi' : 'Periode data' }}
        <input class="{{ $input }}" type="month" name="periode" min="2000-01" max="2099-12"
            value="{{ is_string($periode) ? $periode : now('Asia/Makassar')->format('Y-m') }}" required>
    </label>
    <label class="min-w-0 text-sm font-medium">File Excel (.xlsx)
        <input class="{{ $input }} file:mr-3 file:font-medium file:text-blue-700" type="file" name="file" accept=".xlsx" required>
    </label>
    <button class="ohs-btn ohs-primary disabled:cursor-not-allowed disabled:opacity-50" type="submit">
        <i data-lucide="eye" class="size-4"></i>Periksa file
    </button>
</form>
<div class="mt-3 flex flex-wrap gap-x-4 gap-y-2 text-sm">
    <span id="status-impor" class="font-medium text-slate-600" role="status"></span>
    <a id="link-periode" href="{{ route('kelola.periode.index') }}" class="font-medium text-blue-700 hover:underline">Manajemen Periode</a>
</div>
