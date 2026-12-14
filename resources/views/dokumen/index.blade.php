@extends('layout.master')
@section('title', 'Dokumen OHS')

@section('content')
<div id="dokumen" class="@container text-slate-900">
    {{-- Judul halaman --}}
    <div>
        <h2 class="text-lg font-semibold">
            Dokumen Unit OHS
        </h2>

        <p class="mt-3 text-[13px] text-slate-500">
            Pilih dokumen untuk dibuka.
        </p>
    </div>

    @if ($total)
        {{-- Filter dan pencarian dokumen --}}
        <div role="search" class="mt-4 flex max-w-212 flex-col gap-3 text-sm @2xl:flex-row @2xl:items-end @2xl:gap-4">
            {{-- Input pencarian --}}
            <label class="min-w-0 flex-1">
                Cari dokumen
                <span class="relative mt-1 block">
                    <i data-doc-icon="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-500"></i>
                    <input type="search" id="doc-search" placeholder="Cari dokumen..." autocomplete="off" class="w-full rounded-lg border border-slate-200 bg-white py-2 pr-3 pl-9 transition-colors duration-200 focus:border-blue-500 focus:outline-2 focus:outline-blue-100">
                </span>
            </label>

            {{-- Filter grup --}}
            <label class="flex items-center gap-2 text-xs text-slate-500 @2xl:w-[42%]">
                Grup
                <select id="doc-group" class="min-w-0 flex-1 truncate rounded-lg border border-slate-200 bg-white p-2 text-sm text-slate-900 transition-colors duration-200 focus:border-blue-500 focus:outline-2 focus:outline-blue-100">
                    <option value="">Semua grup</option>
                    @foreach ($groups as $group => $items)
                        <option value="{{ $group }}">
                            {{ $group }}
                        </option>
                    @endforeach
                </select>
            </label>
        </div>

        {{-- Informasi jumlah dokumen --}}
        <p id="doc-status" role="status" aria-live="polite" class="mt-2 mb-4 text-[13px] text-slate-500">
            Menampilkan {{ $total }} dari {{ $total }} dokumen
        </p>

        {{-- Daftar grup dokumen --}}
        @foreach ($groups as $group => $items)
            <section data-group="{{ $group }}" aria-labelledby="group-{{ $loop->index }}" class="mb-8">
                {{-- Nama grup --}}
                <h3 id="group-{{ $loop->index }}" class="mb-4 border-b border-slate-200 pb-2 font-semibold">
                    {{ $group }}
                </h3>

                {{-- Grid kartu dokumen --}}
                <div class="grid gap-4 @lg:grid-cols-2 @3xl:grid-cols-3 @6xl:grid-cols-4">
                    @foreach ($items as $doc)
                        @php
                            $url = $doc['url'] ?? '';
                            $valid = str_starts_with($url, 'https://')
                                && filter_var($url, FILTER_VALIDATE_URL);
                        @endphp

                        {{-- Kartu dokumen --}}
                        <a data-doc="{{ $doc['title'].' '.$doc['desc'] }}"
                            @if ($valid)
                                href="{{ $url }}"
                                target="_blank"
                                rel="noopener noreferrer"
                            @else
                                aria-disabled="true"
                            @endif
                            class="flex items-start gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs transition duration-200 ease-out hover:border-blue-300 hover:shadow-md focus-visible:outline-2 focus-visible:outline-blue-600 motion-safe:hover:-translate-y-0.5 aria-disabled:opacity-65">

                            {{-- Ikon dokumen --}}
                            <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-blue-50 text-blue-600">
                                <i data-doc-icon="{{ $doc['icon'] }}" class="size-5"></i>
                            </span>

                            {{-- Judul dan deskripsi --}}
                            <span class="min-w-0 flex-1 wrap-anywhere">
                                <strong class="block text-[15px] leading-5 font-semibold">
                                    {{ $doc['title'] }}
                                </strong>

                                <span class="mt-1 block text-[13px] leading-5 text-slate-500">
                                    {{ $doc['desc'] }}
                                </span>

                                @unless ($valid)
                                    <span class="text-xs text-amber-800">
                                        Tautan belum tersedia
                                    </span>
                                @endunless
                            </span>

                            {{-- Ikon tautan eksternal --}}
                            @if ($valid)
                                <i data-doc-icon="external-link" class="mt-0.5 size-4 shrink-0 text-slate-500"></i>
                                <span class="sr-only">
                                    Buka di tab baru
                                </span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach

        {{-- Ketika pencarian tidak memiliki hasil --}}
        <div id="doc-empty" hidden class="my-6 rounded-xl border border-slate-200 bg-white p-8 text-center text-sm">
            <p class="text-slate-500">
                Tidak ada dokumen yang cocok.
            </p>
            <button id="doc-reset" type="button" class="mt-3 cursor-pointer rounded-lg bg-blue-600 px-4 py-2 text-white transition-colors duration-200 hover:bg-blue-700">
                Reset pencarian
            </button>
        </div>
    @else
        {{-- Ketika data dokumen belum tersedia --}}
        <p class="my-6 text-sm text-slate-500">
            Daftar dokumen belum tersedia.
        </p>
    @endif

    {{-- Footer --}}
    <footer class="border-t border-slate-200 py-4 text-center text-xs text-slate-500">
        Unit of OHS PT. Semen Tonasa
    </footer>
</div>
@endsection
