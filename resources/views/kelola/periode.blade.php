@extends('layout.app')
@section('title', 'Manajemen Periode')

@section('page')
@php
    $judul = $bulan->translatedFormat('F Y');
    $panel = 'min-w-0 rounded-2xl border border-slate-200 bg-white shadow-xs';
    $ikon = ['kpi' => 'chart-column', 'sot' => 'clipboard-check', 'karyawan' => 'users'];
    $angka = fn ($n) => number_format($n, 0, ',', '.');
@endphp

<div class="@container mx-auto max-w-7xl space-y-5 text-sm">
    <x-breadcrumb :items="['Dashboard' => route('dashboard'), 'Kelola Data' => null, 'Manajemen Periode' => null]" />
    @if ($errors->any())
        <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-red-800">{{ $errors->first() }}</div>
    @endif

    <header class="{{ $panel }} flex flex-wrap items-center justify-between gap-4 p-5 sm:p-6">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">{{ $judul }}</h2>
            <p class="mt-1 text-slate-600">Setiap modul dikunci secara terpisah. Laporan tetap bisa dibaca.</p>
        </div>
        <form method="get" class="flex max-w-full flex-wrap items-center gap-2">
            <label class="sr-only" for="bulan">Periode</label>
            <input id="bulan" type="month" name="periode" value="{{ $periode }}" required min="1000-01" max="9999-12"
                class="min-w-0 max-w-full rounded-lg border border-slate-300 bg-white px-3 py-2 focus:outline-2 focus:outline-blue-500">
            <button class="ohs-btn ohs-primary">Tampilkan</button>
        </form>
    </header>

    <div class="grid gap-4 @4xl:grid-cols-3">
        @foreach ($data as $modul => $row)
            @php
                $nama = \App\Aktivitas::MODUL[$modul];
                $kpi = $modul === 'kpi';
                $terkunci = (bool) $row?->terkunci;
                $siap = $row && (!$kpi || ($row->publikasi !== null && $row->draf === null));
                $aksi = $terkunci ? 'Buka kembali' : 'Kunci periode';
                $tujuan = $kpi ? route('kelola.kpi.edit', $periode) : route("kelola.$modul.index", ['periode' => $periode]);
            @endphp
            <section id="modul-{{ $modul }}" class="{{ $panel }} flex flex-col p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="flex items-center gap-2.5 text-lg font-semibold">
                        <span class="grid size-10 place-items-center rounded-xl bg-blue-50 text-blue-700">
                            <i data-lucide="{{ $ikon[$modul] }}" class="size-5"></i>
                        </span>
                        {{ $nama }}
                    </h3>
                    <span @class(['inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold',
                        'bg-amber-50 text-amber-900' => $terkunci, 'bg-emerald-50 text-emerald-800' => !$terkunci])>
                        <span class="size-1.5 rounded-full bg-current"></span>{{ $terkunci ? 'Terkunci' : 'Terbuka' }}
                    </span>
                </div>
                <div class="my-5 grow">
                    @if (!$row)
                        <p class="text-lg font-semibold">{{ $kpi ? 'Belum diisi' : 'Belum diimpor' }}</p>
                    @elseif ($kpi)
                        <p class="text-xl font-semibold tabular-nums">
                            {{ $row->publikasi ? number_format($row->publikasi['total'], 1, ',', '.').'% terbit' : 'Draf' }}
                        </p>
                    @elseif ($modul === 'sot')
                        <p class="text-xl font-semibold">{{ $angka($row->aman + $row->tidak_aman) }} temuan</p>
                    @else
                        <p class="text-xl font-semibold">{{ $angka($row->jumlah) }} karyawan</p>
                    @endif
                    <p class="mt-1.5 leading-5 text-slate-600">
                        @if ($terkunci)
                            Buka kembali untuk melakukan koreksi.
                        @elseif ($siap)
                            {{ $modul === 'sot' ? $angka($row->aktual).' pengamat. ' : '' }}Siap dikunci setelah pemeriksaan.
                        @elseif ($kpi)
                            {{ $row?->publikasi ? 'Terbitkan revisi yang masih berupa draf.' : 'Terbitkan KPI sebelum mengunci.' }}
                        @else
                            Impor data bulan ini sebelum mengunci.
                        @endif
                    </p>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                    <a class="inline-flex items-center gap-1 py-1.5 font-medium text-blue-700 hover:underline" href="{{ $tujuan }}">
                        {{ $terkunci ? 'Lihat data' : 'Kelola data' }}<i data-lucide="chevron-right" class="size-4"></i>
                    </a>
                    @can('periode.manage')
                        @if ($siap || $terkunci)
                            <button type="button" class="ohs-btn" data-open="periode-{{ $modul }}">{{ $aksi }}</button>
                            <dialog id="periode-{{ $modul }}" aria-labelledby="judul-{{ $modul }}"
                                class="m-auto w-md max-w-[92vw] rounded-2xl p-6 text-slate-900 shadow-xl backdrop:bg-slate-950/40">
                                <h3 id="judul-{{ $modul }}" class="text-lg font-semibold">{{ $aksi }} {{ $nama }}?</h3>
                                <p class="mt-2 leading-6 text-slate-600">
                                    <strong>{{ $judul }}</strong> · {{ $terkunci ? 'Pengguna yang berwenang dapat kembali mengubah data.' : 'Semua perubahan pada modul ini akan diblokir.' }}
                                    Formulir dan pratinjau lama harus dimuat ulang.
                                </p>
                                <form method="post" class="mt-4" action="{{ route('kelola.periode.ubah', [$modul, $periode]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="aksi" value="{{ $terkunci ? 'buka' : 'kunci' }}">
                                    <input type="hidden" name="versi" value="{{ $row->versi }}">
                                    <label class="block font-medium">Alasan
                                        <textarea name="alasan" rows="3" required minlength="5" maxlength="200" autofocus
                                            class="mt-2 w-full rounded-lg border border-slate-300 p-3 font-normal focus:outline-2 focus:outline-blue-500"></textarea>
                                    </label>
                                    <p class="mt-1 text-xs text-slate-500">5–200 karakter. Hindari data pribadi. Alasan masuk ke Riwayat Aktivitas.</p>
                                    <div class="mt-5 flex flex-wrap justify-end gap-2">
                                        <button type="button" data-dismiss class="ohs-btn">Batal</button>
                                        <button class="ohs-btn ohs-primary">{{ $aksi }}</button>
                                    </div>
                                </form>
                            </dialog>
                        @endif
                    @endcan
                </div>
            </section>
        @endforeach
    </div>
    @cannot('periode.manage')
        <p class="text-slate-600">Hubungi Admin atau Super Admin untuk mengunci atau membuka kembali periode.</p>
    @endcannot

    @if ($riwayat !== null)
        <section class="{{ $panel }}">
            <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-5">
                <h2 class="flex items-center gap-2 text-base font-semibold">
                    <i data-lucide="history" class="size-5 text-blue-600"></i>Perubahan status · {{ $judul }}
                </h2>
                <a href="{{ route('aktivitas.index', ['q' => $periode]) }}" class="font-medium text-blue-700 hover:underline">Riwayat Aktivitas</a>
            </header>
            <ul class="divide-y divide-slate-100">
                @forelse ($riwayat as $log)
                    <li class="grid items-center gap-2 px-5 py-4 @3xl:grid-cols-[14rem_1fr_12rem]">
                        <div>
                            <p class="font-semibold">{{ \App\Aktivitas::MODUL[$log->modul] }} {{ $log->aksi === 'kunci' ? 'dikunci' : 'dibuka kembali' }}</p>
                            <p class="mt-1 text-xs text-slate-500 wrap-anywhere">{{ $log->username }}</p>
                        </div>
                        <p class="wrap-anywhere text-slate-700">{{ $log->ringkasan }}</p>
                        <time class="text-xs text-slate-500 @3xl:text-right">{{ \Carbon\Carbon::parse($log->waktu_utc, 'UTC')->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('j M Y, H.i') }} WITA</time>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-slate-500">Belum ada perubahan status yang tercatat untuk bulan ini.</li>
                @endforelse
            </ul>
        </section>
    @endif
</div>
@endsection
