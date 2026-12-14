@extends('layout.app')

@section('navbar-action')
    @can('kelola.preview')
        @php
            $module = match (request()->route()->getName()) {
                'dashboard' => 'kpi',
                'sot' => 'sot',
                'dokumen' => 'dokumen',
                'karyawan' => 'karyawan',
                default => null,
            };
        @endphp
        @if ($module)
            <a id="manage-link" class="ohs-btn" aria-label="Kelola Data" title="Kelola Data"
            href="{{ route('kelola.'.$module.'.index', request()->only(['tahun', 'bulan', 'periode', 'lokasi', 'departemen', 'workgroup', 'grup'])) }}">
                <i data-lucide="settings-2" class="size-4"></i><span class="hidden sm:inline">Kelola Data</span>
            </a>
        @endif
    @endcan
@endsection

@section('page')
    @yield('content')
@endsection
