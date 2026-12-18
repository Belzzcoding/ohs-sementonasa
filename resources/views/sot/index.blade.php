@extends('layout.master')
@section('title', 'Laporan SOT')

@section('content')
@if ($bulan->isEmpty())
    <section class="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-600">
        <h2 class="mb-1 text-lg font-semibold text-slate-900">Belum ada laporan SOT</h2>
        <p>Laporan tersedia setelah petugas menyimpan hasil impor bulanan.</p>
        @can('sot.import')
            <a href="{{ route('kelola.sot.index') }}" class="ohs-btn ohs-primary mt-4">Impor temuan SOT</a>
        @endcan
    </section>
@else
@php
    $n = fn($v) => number_format($v, 0, ',', '.');
    $pct = fn($v,$sum) => $sum ? number_format(100*$v/$sum,1,',','.').'%' : '–';
    $total = $safe + $unsafe;
    $a = $pct($safe,$total);
    $b = $pct($unsafe,$total);
    $cards = [
        ['users', 'Total Karyawan', ($dept !== '' ? $dept : 'Semua departemen').($loc !== '' ? ' · Semua lokasi' : ''),
            $jumlahKaryawan === null ? '–' : $n($jumlahKaryawan), $jumlahKaryawan === null ? '' : 'orang',
            $jumlahKaryawan === null ? 'Data karyawan belum tersedia untuk cakupan ini' : "Data karyawan $period"],
        ['clipboard-list','Total Observasi','Aman + tidak aman',$n($total),'temuan',"Aman $a · Tidak aman $b"],
        ['shield-check','Observasi Aman','Perilaku dan kondisi aman',$n($safe),'temuan',"$a dari total observasi"],
        ['triangle-alert','Observasi Tidak Aman','Perlu tindak lanjut',$n($unsafe),'temuan',$selesai === null ? 'Rincian belum tersedia' : $n($unsafe - $selesai).' belum ditindaklanjuti'],
        ['target','Realisasi Pengamat',$loc !== '' ? 'Lokasi terpilih' : ($dept === '' ? 'Perusahaan' : $dept),$pct($observers, $sasaran),'',
            $n($observers).' pengamat · '.($sasaran ? 'Target '.$n($sasaran) : ($loc === '' ? 'Target belum diisi' : 'Tanpa target lokasi'))],
    ];
@endphp

<div id="sot" class="@container space-y-6 text-[13px] wrap-anywhere text-slate-500">
    <details open class="sot-panel">
        <summary class="text-lg font-semibold text-slate-900 sm:list-none">Filter Laporan SOT</summary>
        <form id="sot-filter" data-options="{{ json_encode($filter) }}" action="{{ route('sot') }}" method="GET"
            class="mt-4 grid items-end gap-3 sm:grid-cols-2 @5xl:grid-cols-[repeat(4,minmax(0,1fr))_auto]">
            <label>Periode Bulan
                <select name="periode">
                    @foreach ($bulan as $key => $jumlah)
                        <option value="{{ $key }}" @selected($periodeSot === $key)>{{ \Carbon\Carbon::parse($key.'-01')->locale('id')->translatedFormat('F Y') }}</option>
                    @endforeach
                </select>
            </label>
            @foreach (['departemen' => $dept, 'workgroup' => $wg] as $field => $selected)
                <label>{{ ucfirst($field) }}
                    <select name="{{ $field }}">
                        <option value="">Semua {{ $field }}</option>
                        @foreach ($filter[$loc][$field] as $name)
                            <option value="{{ $name }}" @selected($name === $selected)>{{ $name }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
            <label>Lokasi
                <select name="lokasi">
                    @foreach ($filter as $code => $choices)
                        <option value="{{ $code }}" @selected((string) $code === $loc)>{{ $code === '' ? 'Semua lokasi' : $code }}</option>
                    @endforeach
                </select>
            </label>
            <div class="flex gap-2">
                <a class="rounded-lg border px-3 py-2 hover:bg-slate-50" href="{{ route('sot') }}">Reset</a>
                <button class="rounded-lg bg-blue-600 px-3 py-2 font-semibold text-white hover:bg-blue-700">Terapkan Filter</button>
            </div>
        </form>
        <p class="mt-3">{{ $loc !== '' ? "Lokasi $loc" : 'Semua lokasi' }} · Pengamat: {{ $dept !== '' ? $dept : 'semua departemen' }} · Observasi: {{ $wg !== '' ? $wg : 'semua workgroup' }}</p>
    </details>

    <section>
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h2>Ringkasan Laporan SOT</h2>
            <div class="flex flex-wrap items-center gap-3">
                <p>Periode: <b class="text-slate-900">{{ $period }}</b></p>
                <x-ekspor modul="sot" :filter="['periode' => $periodeSot, 'lokasi' => $loc, 'departemen' => $dept, 'workgroup' => $wg]" />
            </div>
        </div>
        <div class="grid gap-4 @lg:grid-cols-2 @3xl:grid-cols-3 @5xl:grid-cols-5">
            @foreach($cards as [$icon,$title,$sub,$value,$unit,$note])
                <article class="sot-panel flex flex-col gap-2 p-4!">
                    <div class="flex items-center gap-3">
                        <span class="rounded-lg bg-blue-50 p-2 text-blue-600"><i data-lucide="{{ $icon }}" class="size-5"></i></span>
                        <div><h3 class="text-sm font-semibold text-slate-900">{{ $title }}</h3><p class="text-xs">{{ $sub }}</p></div>
                    </div>
                    <div class="mt-auto text-[34px] leading-tight font-bold {{ $icon === 'triangle-alert' ? 'text-red-600' : 'text-slate-900' }}">
                        {{ $value }}<span class="ml-1 text-lg font-semibold text-slate-500">{{ $unit }}</span>
                    </div>
                    <p class="text-xs">{{ $note }}</p>
                </article>
            @endforeach
        </div>
    </section>

    <section class="sot-panel">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2>Pengamat vs Target per Departemen</h2>
                <p>{{ $period }} · {{ count($bars) }} departemen</p>
            </div>
            <div class="flex flex-wrap gap-3 text-xs">
                <span><b class="text-blue-600">■</b> Aktual</span>
                @if ($loc === '')
                    <span><b class="text-slate-400">■</b> Target</span>
                    <span><b class="text-amber-600">●</b> Realisasi</span>
                    <span><b class="text-red-600">┄</b> Minimum 85%</span>
                @endif
            </div>
        </div>
        <div class="relative my-4 h-85">
            <canvas id="sot-chart" data-bars="{{ json_encode($bars) }}" data-target="{{ json_encode((object) $target) }}" data-global="{{ (int) ($loc === '') }}" role="img" aria-label="Jumlah pengamat. Rincian tersedia pada kartu di bawah."></canvas>
        </div>
        @if ($loc !== '')<p>Target berlaku untuk semua lokasi. Hapus filter lokasi untuk membandingkan realisasi.</p>@endif
        <p>Nama yang sama dihitung sekali di tiap departemen dan sekali pada total perusahaan. Pilih departemen untuk melihat nomor dokumen tidak aman.</p>
        <div id="departments" class="mt-4 grid grid-cols-2 gap-2 border-t border-slate-200 pt-4 sm:grid-cols-[repeat(auto-fill,minmax(125px,1fr))]">
            @foreach ($bars as $name => $count)
                @php
                    $tujuan = $target[$name] ?? null;
                @endphp
                <button data-open="dept-{{ $loop->index }}" @if($loop->iteration>8) data-extra @endif
                        class="flex flex-col gap-2 rounded-lg border border-slate-200 bg-slate-50 p-2.5 text-left text-xs hover:border-blue-400 hover:bg-blue-50">
                    <span>{{ $name }}</span>
                    <strong class="mt-auto text-lg text-slate-900">{{ $pct($count, $tujuan) }}</strong>
                    <span>{{ $n($count) }} / {{ $tujuan ? $n($tujuan) : '–' }} orang</span>
                </button>
                <dialog id="dept-{{ $loop->index }}" aria-label="{{ $name }}">
                    <h2>{{ $name }}</h2>
                    <p>{{ $count }} pengamat · Target {{ $tujuan ?? '–' }} · Realisasi {{ $pct($count, $tujuan) }}</p>
                    <h3 class="mt-4 font-semibold">Nomor Dokumen Tidak Aman</h3>
                    <ul class="mt-2 grid max-h-60 grid-cols-2 gap-2 overflow-y-auto">
                        @forelse ($dokumen[$name] ?? [] as $nomor)
                            <li class="rounded-md bg-slate-100 px-2 py-1 font-mono text-xs">{{ $nomor }}</li>
                        @empty
                            <li class="col-span-2">Tidak ada dokumen tidak aman pada cakupan ini.</li>
                        @endforelse
                    </ul>
                    <form method="dialog"><button>Tutup</button></form>
                </dialog>
            @endforeach
        </div>
        @if(count($bars)>8)
            <button class="more sm:hidden" aria-expanded="false" aria-controls="departments">Tampilkan semua departemen ({{ count($bars) }})</button>
        @endif
    </section>
    <div class="grid items-start gap-4 @4xl:grid-cols-[2fr_1fr]">
        <section class="sot-panel">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2>Distribusi Observasi per Workgroup</h2>
                <span>{{ $period }} · {{ count($list) }} Workgroup</span>
            </div>
            <div id="workgroups" class="mt-3 grid gap-3">
                @foreach ($list as $name => $row)
                    @php
                        $s = $row[0];
                        $u = $row[1];
                        $sum = $s + $u;
                        $percentage = 100 * $s / max(1, $sum);
                    @endphp
                    <button data-open="wg-{{ $loop->index }}" @if($loop->iteration>5) data-extra @endif
                            class="grid gap-2 rounded-lg p-2.5 text-left hover:bg-slate-50">
                        <span class="flex flex-wrap items-center justify-between gap-2">
                            <strong class="text-sm text-slate-900">{{ $name }}</strong>
                            <span>{{ $n($sum) }} observasi</span>
                            <span class="text-xs font-medium text-blue-600">Detail</span>
                            <i data-lucide="chevron-right" class="size-4"></i>
                        </span>
                        <span class="h-2.5 overflow-hidden rounded-full bg-red-600">
                            <span class="block h-full bg-blue-600" style="width:{{ $percentage }}%"></span>
                        </span>
                        <span class="flex flex-wrap gap-x-3 text-xs">
                            <span><b class="text-blue-600">●</b> Aman {{ $n($s) }} ({{ $pct($s,$sum) }})</span>
                            <span><b class="text-red-600">●</b> Tidak aman {{ $n($u) }} ({{ $pct($u,$sum) }})</span>
                        </span>
                    </button>
                    <dialog id="wg-{{ $loop->index }}" aria-label="{{ $name }}">
                        <h2>{{ $name }}</h2>
                        <p>{{ $period }} · {{ $n($sum) }} observasi</p>
                        <p>{{ $s }} aman · {{ $u }} tidak aman</p>
                        <p>{{ $u === 0 ? 'Tidak ada temuan tidak aman.' : ($selesai === null ? 'Rincian belum tersedia.' : (($status[$name]->selesai ?? 0).' dari '.$u.' sudah ditindaklanjuti.')) }}</p>
                        <form method="dialog"><button>Tutup</button></form>
                    </dialog>
                @endforeach
            </div>
            @if(count($list)>5)
                <button class="more" aria-expanded="false" aria-controls="workgroups">Tampilkan semua Workgroup ({{ count($list) }})</button>
            @endif
        </section>

        <div class="grid gap-4">
            <section class="sot-panel">
                <h2>Rasio Temuan SOT</h2>
                <div class="mx-auto my-4 grid aspect-square w-full max-w-55 place-items-center rounded-full"
                    style="background:conic-gradient(#2563eb {{ 100*$safe/max(1,$total) }}%, #dc2626 0)">
                    <div class="grid size-[72%] place-content-center rounded-full bg-white text-center text-xs">
                        <strong class="text-3xl text-slate-900">{{ $a }}</strong>Observasi aman
                    </div>
                </div>
                <div class="flex flex-wrap justify-center gap-3 text-xs">
                    <span><b class="text-blue-600">●</b> Aman {{ $n($safe) }} ({{ $a }})</span>
                    <span><b class="text-red-600">●</b> Tidak aman {{ $n($unsafe) }} ({{ $b }})</span>
                </div>
            </section>
            <section class="sot-panel">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2>Status Tindak Lanjut</h2>
                    <span>{{ $n($unsafe) }} temuan tidak aman</span>
                </div>
                @if (!$unsafe)
                    <p class="mt-4">Tidak ada temuan tidak aman pada cakupan ini.</p>
                @elseif ($selesai === null)
                    <p class="mt-4">Rincian tindak lanjut belum tersedia untuk periode ini.</p>
                @else
                    <div class="my-4 h-2.5 overflow-hidden rounded-full bg-amber-400">
                        <div class="h-full bg-emerald-600" style="width:{{ 100*$selesai/$unsafe }}%"></div>
                    </div>
                    @foreach (['Sudah ditindaklanjuti' => $selesai, 'Belum ditindaklanjuti' => $unsafe - $selesai] as $label => $value)
                        <p class="mt-2 flex flex-wrap justify-between gap-2">
                            <span><b class="{{ $loop->first ? 'text-emerald-600' : 'text-amber-500' }}">●</b> {{ $label }}</span>
                            <strong class="text-slate-900">{{ $n($value) }} · {{ $pct($value, $unsafe) }}</strong>
                        </p>
                    @endforeach
                    @if ($terakhir)
                        <p class="mt-4 text-xs">Diperbarui {{ \Carbon\Carbon::parse($terakhir, 'UTC')->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y H:i') }} WITA</p>
                    @endif
                @endif
                @can('sot.import')
                    <a class="mt-4 inline-flex font-semibold text-blue-700" href="{{ route('kelola.sot.temuan', ['periode' => $periodeSot, 'lokasi' => $loc, 'workgroup' => $wg]) }}">Lihat tindak lanjut →</a>
                @endcan
            </section>
        </div>
    </div>

    <section class="sot-panel">
        <h2>Tren Realisasi Pelaporan SOT</h2>
        <p>Seluruh perusahaan · Januari sampai Desember {{ $tahun }} · Minimum 85%</p>
        <div class="relative mt-4 h-64">
            <canvas id="sot-tren" data-values="{{ json_encode($tren) }}" role="img" aria-label="Tren pengamat dan realisasi perusahaan per bulan"></canvas>
        </div>
        <p class="mt-3">Persentase memakai nama pengamat unik dan target perusahaan. Bulan tanpa target tidak memiliki persentase.</p>
        <details class="mt-4">
            <summary class="cursor-pointer font-semibold text-blue-700">Lihat angka bulanan</summary>
            <table class="mt-2 w-full text-right text-xs">
                <thead><tr><th class="text-left">Bulan</th><th>Aktual</th><th>Target</th><th>Realisasi</th></tr></thead>
                <tbody>
                    @foreach ($tren as $row)
                        <tr class="border-t border-slate-100">
                            <td class="py-2 text-left">{{ explode(' ', 'Jan Feb Mar Apr Mei Jun Jul Agu Sep Okt Nov Des')[$loop->index] }}</td>
                            <td>{{ $row ? $n($row->aktual) : '–' }}</td>
                            <td>{{ $row?->target_perusahaan ? $n($row->target_perusahaan) : '–' }}</td>
                            <td>{{ $pct($row?->aktual, $row?->target_perusahaan) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </details>
    </section>
    <footer class="border-t border-slate-200 py-4 text-center text-xs">Unit of OHS PT. Semen Tonasa</footer>
</div>
@endif
@endsection
