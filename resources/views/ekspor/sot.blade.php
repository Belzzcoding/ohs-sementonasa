@extends('ekspor.layout')
@section('judul', 'Laporan SOT')
@section('periode', $period)
@section('isi')
@php
    $batas = 85;
@endphp
<table class="angka">
    <tr>
        <td>Observasi <strong>{{ $angka($safe + $unsafe) }}</strong></td>
        <td>Aman <strong>{{ $angka($safe) }}</strong></td>
        <td>Tidak aman <strong>{{ $angka($unsafe) }}</strong></td>
        <td>Pengamat unik <strong>{{ $angka($observers) }}</strong></td>
    </tr>
</table>
<div class="panel">
    <b>Lokasi</b> &nbsp; {{ $loc === '' ? 'Semua lokasi' : $loc }}<br>
    <b>Pengamat</b> &nbsp; {{ $dept === '' ? 'Semua departemen' : $dept }}<br>
    <b>Observasi</b> &nbsp; {{ $wg === '' ? 'Semua workgroup' : $wg }}
</div>
<h2>Realisasi pengamat</h2>
<p>Aktual <b>{{ $angka($observers) }}</b> &nbsp; · &nbsp; Target <b>{{ $angka($sasaran) }}</b> &nbsp; · &nbsp; Realisasi <b>{{ $persen($observers, $sasaran) }}</b> &nbsp; · &nbsp; Minimum {{ $batas }}%</p>
<table>
    <thead><tr><th style="width:49%">Departemen</th><th>Aktual</th><th>Target</th><th>Realisasi</th></tr></thead>
    <tbody>
        @foreach ($bars as $nama => $jumlah)
            @php
                $tujuan = $target[$nama] ?? null;
            @endphp
            <tr>
                <td>{{ $nama }}</td><td>{{ $angka($jumlah) }}</td><td>{{ $angka($tujuan) }}</td>
                <td class="{{ !$tujuan ? '' : (100*$jumlah >= $batas*$tujuan ? 'baik' : 'kurang') }}">{{ $persen($jumlah, $tujuan) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
<p class="note">Nama pengamat dihitung sekali per cakupan. Jumlah per departemen bisa melebihi jumlah unik perusahaan.
    {{ $loc !== '' ? 'Target hanya berlaku untuk semua lokasi.' : 'Target yang belum diisi ditandai dengan tanda pisah.' }}
</p>
<p class="note">Karyawan di {{ $dept === '' ? 'semua departemen' : $dept }} untuk semua lokasi · {{ $angka($jumlahKaryawan) }}</p>

<div class="halaman">
    <h2>Temuan per workgroup · {{ $period }}</h2>
    <p class="note">Cakupan observasi mengikuti lokasi dan workgroup. Filter departemen berlaku untuk pengamat dan karyawan.</p>
</div>
<table class="padat">
    <thead><tr><th style="width:36%">Workgroup</th><th>Aman</th><th>Tidak aman</th><th>Sudah*</th><th>Belum*</th></tr></thead>
    <tbody>
        @foreach ($list as $nama => [$aman, $tidak])
            @php
                $sudah = $selesai === null && $tidak ? null : (int) ($status[$nama]->selesai ?? 0);
            @endphp
            <tr>
                <td>{{ $nama }}</td><td>{{ $angka($aman) }}</td><td>{{ $angka($tidak) }}</td>
                <td>{{ $angka($sudah) }}</td><td>{{ $angka($sudah === null ? null : $tidak - $sudah) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
<p class="note">* Tindak lanjut temuan tidak aman.
    @if ($selesai === null)
        Rincian belum tersedia untuk periode ini.
    @else
        {{ $angka($selesai) }} sudah dan {{ $angka($unsafe - $selesai) }} belum ditindaklanjuti.
    @endif
</p>
<h2>Tren perusahaan · {{ $tahun }}</h2>
<table class="padat">
    <thead><tr><th style="width:31%">Bulan</th><th>Pengamat unik</th><th>Target perusahaan</th><th>Realisasi</th></tr></thead>
    <tbody>
        @foreach ($tren as $i => $bulan)
            <tr>
                <td>{{ \App\Models\Kpi::BULAN[$i] }}</td><td>{{ $angka($bulan?->aktual) }}</td>
                <td>{{ $angka($bulan?->target_perusahaan) }}</td><td>{{ $persen($bulan?->aktual, $bulan?->target_perusahaan) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
<p class="note">Tren memakai seluruh perusahaan sepanjang tahun. Realisasi hanya dihitung saat target perusahaan tersedia.</p>
@endsection
