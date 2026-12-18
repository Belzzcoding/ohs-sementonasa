@extends('layout.app')
@section('title', 'Kelola KPI')

@section('navbar-action')
    <a id="report-link" class="ohs-btn" href="{{ route('dashboard', ['tahun' => $year, 'bulan' => $month]) }}">
        <i data-lucide="external-link" class="size-4"></i><span class="hidden sm:inline">Lihat Dashboard</span>
    </a>
@endsection

@section('page')
<x-breadcrumb :items="['Dashboard' => route('dashboard'), 'Kelola Data' => null, 'KPI' => null]" />

<section class="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
    <header class="flex flex-wrap items-center justify-between gap-4 p-5 sm:p-6">
        <div class="flex items-center gap-3">
            <span class="hidden size-11 place-items-center rounded-xl bg-blue-50 text-blue-600 sm:grid">
                <i data-lucide="chart-column" class="size-5"></i>
            </span>
            <div>
                <h2 class="text-lg font-semibold">KPI Safety Performance</h2>
                <p class="mt-1 text-sm text-slate-500">Target total ≥ {{ $target }}% · {{ $rows->whereNotNull('publikasi')->count() }} bulan terbit</p>
            </div>
        </div>
        <form class="flex flex-wrap items-center gap-2 text-sm" method="GET">
            <a class="font-medium text-blue-700 hover:underline" href="{{ route('kelola.periode.index', ['periode' => sprintf('%04d-%02d', $year, $month)]) }}">Manajemen Periode</a>
            <label>Tahun
                <input class="ml-1 w-24 rounded-lg border border-slate-300 px-3 py-2" type="number" name="tahun"
                    min="1000" max="9999" required value="{{ $year }}">
            </label>
            <button class="ohs-btn">Tampilkan</button>
        </form>
    </header>

    <table id="kelola-table" class="w-full text-left text-sm">
        <thead class="border-y border-slate-200 bg-slate-50 text-[13px] text-slate-600 max-md:sr-only">
            <tr>
                @foreach (['Periode', 'Status', 'Skor draf', 'Skor terbit', 'Aksi'] as $text)
                    <th scope="col" class="last:text-right">{{ $text }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach ($months as $name)
                @php
                    $num = $loop->iteration;
                    $periode = sprintf('%04d-%02d', $year, $num);
                    $row = $rows->get($periode);
                    $live = $row?->publikasi['total'] ?? null;
                    $draft = $drafts->get($periode);
                    $status = $draft ? ($live === null ? 'Draf' : 'Revisi') : ($row ? 'Terbit' : 'Belum diisi');
                @endphp
                <tr @class(['bg-blue-50/50' => $month === $num])>
                    <td>{{ $name }} {{ $year }}</td>
                    <td data-label="Status">
                        <span @class(['inline-flex rounded-full px-2.5 py-1 text-xs font-medium',
                            'bg-amber-50 text-amber-800' => $draft, 'bg-emerald-50 text-emerald-800' => $row && !$draft,
                            'bg-slate-100 text-slate-600' => !$row])>{{ $status }}</span>
                        @if ($row?->terkunci)
                            <span class="ml-1 text-xs font-semibold text-amber-800">Terkunci</span>
                        @endif
                    </td>
                    <td data-label="Skor draf">
                        @if ($draft && $draft['total'] === null)
                            {{ $draft['lengkap'] }}/8 lengkap
                        @else
                            {{ $draft ? number_format($draft['total'], 1, ',', '.').'%' : '–' }}
                        @endif
                    </td>
                    <td data-label="Skor terbit">
                        @if ($live !== null)
                            <a href="{{ route('dashboard', ['tahun' => $year, 'bulan' => $num]) }}">
                                {{ number_format($live, 1, ',', '.') }}% <i data-lucide="external-link"></i>
                            </a>
                        @else
                            –
                        @endif
                    </td>
                    <td>
                        @can($row ? 'data.update' : 'data.create')
                            <a href="{{ route('kelola.kpi.edit', $periode) }}">
                                {{ $row?->terkunci ? 'Lihat' : ($draft ? 'Tinjau draf' : ($row ? 'Revisi' : 'Isi KPI')) }}
                                <i data-lucide="chevron-right"></i>
                            </a>
                        @endcan
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</section>
@endsection
