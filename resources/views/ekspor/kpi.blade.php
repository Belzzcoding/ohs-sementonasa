@extends('ekspor.layout')
@section('judul', 'Kinerja Keselamatan Kerja')
@section('periode', \Carbon\Carbon::parse($kpi->periode.'-01')->locale('id')->translatedFormat('F Y'))
@section('isi')
@php
    $total = $kpi->publikasi['total'];
    $batas = \App\Models\Kpi::AMBANG;
@endphp
<table class="angka">
    <tr>
        <td>Skor KPI <strong>{{ $angka($total, 1) }}%</strong></td>
        <td>Target minimum <strong>{{ $batas }}%</strong></td>
        <td style="width:39%">Status <strong>{{ $total >= $batas ? 'Tercapai' : 'Belum tercapai' }}</strong></td>
    </tr>
</table>
<h2>Kontribusi indikator</h2>
<table>
    <thead><tr>
        <th style="width:34%">Indikator</th><th style="width:25%">Realisasi dan target</th>
        <th>Skor</th><th>Bobot</th><th>Kontribusi</th>
    </tr></thead>
    <tbody>
        @foreach (array_keys(\App\Models\Kpi::INDIKATOR) as $key)
            @php
                $item = $kpi->publikasi['cards'][$key];
            @endphp
            <tr>
                <td><strong>{{ $item['name'] }}</strong><br><span class="note">{{ $item['label'] }}</span></td>
                <td>{{ $item['info'] }}</td>
                <td><b>{{ $angka($item['score'], 1) }}%</b></td>
                <td>{{ $item['weight'] }}%</td>
                <td>{{ $angka($item['score'] * $item['weight'] / 100, 2) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
<p class="note">Kontribusi dalam poin diperoleh dari skor dikali bobot. Pembulatan hanya untuk tampilan.</p>
<h2>Skor bulanan {{ $tahun }}</h2>
<table class="tren">
    <thead><tr>
        @foreach (\App\Models\Kpi::BULAN as $nama)<th>{{ substr($nama, 0, 3) }}</th>@endforeach
    </tr></thead>
    <tbody><tr>
        @for ($i = 1; $i <= 12; $i++)
            @php
                $skor = $tren->get(sprintf('%s-%02d', $tahun, $i));
            @endphp
            <td>{{ $skor === null ? '–' : $angka($skor, 1).'%' }}</td>
        @endfor
    </tr></tbody>
</table>
<div class="panel">Laporan ini menggunakan nilai dan bobot KPI yang telah diterbitkan. Tanda pisah menunjukkan bulan yang belum memiliki publikasi.
    @if ($kpi->terbit_at)
        <br>Publikasi periode terpilih · {{ $kpi->terbit_at->timezone('Asia/Makassar')->format('d/m/Y H:i') }} WITA
    @endif
</div>
@endsection
