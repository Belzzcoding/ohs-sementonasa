@extends('layout.kelola', [
    'label' => 'KPI', 'icon' => 'chart-column', 'action' => 'Tambah periode', 'import' => false,
    'reportUrl' => route('dashboard', ['tahun' => 2026, 'bulan' => $month]),
])
@section('heading', 'KPI Safety Performance')
@section('description', 'Skor bulanan tahun 2026 · Target total ≥ 85%')

@section('content')
    <x-kelola-table :columns="['Periode', 'Indikator', 'Skor total', 'Pencapaian']" placeholder="Cari periode atau skor">
        @foreach (array_reverse($trend, true) as $num => $score)
            @continue($score === null)
            <tr @if ($month === $num) class="bg-blue-50/60" @endif>
                <td>{{ $months[$num - 1] }} 2026</td>
                <td>8 dari 8</td>
                <td class="font-semibold">{{ number_format($score, 1, ',', '.') }}%</td>
                <td>
                    <span @class(['inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium',
                        'bg-emerald-50 text-emerald-800' => $score >= 85, 'bg-red-50 text-red-800' => $score < 85])>
                        <span class="size-1.5 rounded-full bg-current"></span>{{ $score >= 85 ? 'Tercapai' : 'Belum tercapai' }}
                    </span>
                </td>
                <td><a href="{{ route('dashboard', ['tahun' => 2026, 'bulan' => $num]) }}">Lihat skor <i data-lucide="chevron-right"></i></a></td>
            </tr>
        @endforeach
    </x-kelola-table>
@endsection

@section('fields')
    <label>Periode laporan<input type="month" name="periode" value="2026-10" required></label>
    <fieldset>
        <legend class="mb-3 text-sm font-semibold">Realisasi delapan indikator</legend>
        <div class="grid grid-cols-2 gap-3">
            @foreach (['Fatality', 'LTIFR', 'LTISR', 'NoFA', 'SOT', 'MCU', 'CAM', 'SSD'] as $key)
                <label>{{ $key }}<input type="number" name="{{ $key }}" min="0" step="{{ in_array($key, ['LTIFR','LTISR']) ? 'any' : '1' }}" required></label>
            @endforeach
        </div>
    </fieldset>
@endsection
