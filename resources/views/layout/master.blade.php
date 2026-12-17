@extends('layout.app')

@section('navbar-action')
    @can('kelola.view')
        @php
            // Pakai periode yang tampil, termasuk ketika URL belum memiliki filter.
            $manageUrl = match (request()->route()->getName()) {
                'dashboard' => route('kelola.kpi.index', ['tahun' => $year, 'bulan' => $month]),
                'sot' => route('kelola.sot.index', array_filter([
                    'periode' => $periodeSot ?? '',
                    'lokasi' => $loc ?? '',
                    'departemen' => $dept ?? '',
                    'workgroup' => $wg ?? '',
                ], fn ($value) => $value !== '')),
                'dokumen' => route('kelola.dokumen.index', request()->only('grup')),
                'karyawan' => route('kelola.karyawan.index', request()->only('periode', 'departemen')),
                default => null,
            };
        @endphp
        @if ($manageUrl)
            <a id="manage-link" class="ohs-btn" aria-label="Kelola Data" title="Kelola Data" href="{{ $manageUrl }}">
                <i data-lucide="settings-2" class="size-4"></i><span class="hidden sm:inline">Kelola Data</span>
            </a>
        @endif
    @endcan
@endsection

@section('page')
    @yield('content')
@endsection
