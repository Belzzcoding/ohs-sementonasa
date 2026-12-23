@extends('layout.app')
@section('title', 'Portal Terpadu')

@section('page')
<div id="portal" class="flex min-h-[calc(100dvh-7.5rem)] w-full flex-col text-slate-900">
    <div>
        <h2 class="text-lg font-semibold">
            Daftar Portal
        </h2>
        <p class="mt-1 text-[13px] text-slate-500">
            Pilih kartu portal di bawah untuk membukanya di tab baru.
        </p>
    </div>

    @php
        $items = config('ohs.portal', []);
    @endphp

    @if ($items)
        <section class="mt-6 grid w-full gap-6 md:grid-cols-2">
            @foreach ($items as $item)
                @php
                    $url = trim((string) ($item['url'] ?? ''));
                    $valid = filter_var($url, FILTER_VALIDATE_URL)
                        && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true);
                    $icon = $item['icon'] ?? 'external-link';

                    $rawImage = trim((string) ($item['image'] ?? ''));
                    $imageSrc = null;
                    if ($rawImage !== '') {
                        if (filter_var($rawImage, FILTER_VALIDATE_URL) && in_array(strtolower((string) parse_url($rawImage, PHP_URL_SCHEME)), ['http', 'https'], true)) {
                            $imageSrc = $rawImage;
                        } elseif (! str_contains($rawImage, ':')) {
                            $imageSrc = asset(ltrim($rawImage, '/'));
                        }
                    }
                @endphp

                <a
                    @if ($valid)
                        href="{{ $url }}"
                        target="_blank"
                        rel="noopener noreferrer"
                    @else
                        aria-disabled="true"
                    @endif
                    class="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white text-center shadow-sm transition-all duration-300 ease-out focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 {{ $valid ? 'hover:border-blue-300 hover:shadow-xl hover:shadow-slate-900/10 motion-safe:hover:-translate-y-1.5' : 'cursor-not-allowed opacity-70' }}">
                    <div class="relative h-64 w-full shrink-0 overflow-hidden bg-slate-100">
                        @if ($imageSrc)
                            <img src="{{ $imageSrc }}" alt=""
                                class="h-full w-full object-cover object-center transition-transform duration-500 ease-out {{ $valid ? 'motion-safe:group-hover:scale-105' : '' }}">
                            <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-slate-900/25 via-transparent to-transparent"></div>
                        @else
                            <div class="grid h-full w-full place-items-center bg-gradient-to-br from-[#0f172a] via-[#193467] to-blue-600 transition-transform duration-500 ease-out {{ $valid ? 'motion-safe:group-hover:scale-105' : '' }}">
                                <span class="grid size-16 place-items-center rounded-2xl border border-white/20 bg-white/10 text-white backdrop-blur-xs">
                                    <i data-lucide="{{ $icon }}" class="size-8"></i>
                                </span>
                            </div>
                        @endif

                        @if ($valid)
                            <span class="absolute top-3 right-3 grid size-9 place-items-center rounded-full bg-white/90 text-slate-700 shadow-sm backdrop-blur-xs transition-colors duration-200 group-hover:bg-blue-600 group-hover:text-white">
                                <i data-lucide="external-link" class="size-4"></i>
                            </span>
                            <span class="sr-only">Buka di tab baru</span>
                        @endif
                    </div>

                    <div class="flex flex-1 flex-col items-center px-6 py-7">
                        <h3 class="text-2xl font-semibold tracking-tight text-slate-900 transition-colors duration-200 {{ $valid ? 'group-hover:text-blue-700' : '' }}">
                            {{ $item['title'] }}
                        </h3>

                        @if (! empty($item['desc']))
                            <p class="mt-3 max-w-md text-base leading-relaxed text-slate-600">
                                {{ $item['desc'] }}
                            </p>
                        @endif

                        @unless ($valid)
                            <span class="mt-4 inline-flex items-center rounded-full bg-amber-50 px-3 py-1 text-xs font-medium text-amber-800 ring-1 ring-amber-200">
                                Tautan belum tersedia
                            </span>
                        @endunless
                    </div>
                </a>
            @endforeach
        </section>
    @else
        <p class="my-6 text-sm text-slate-500">
            Daftar portal belum tersedia.
        </p>
    @endif

    <footer class="mt-auto pt-8">
        <div class="border-t border-slate-200 py-4 text-center text-xs text-slate-500">
            Unit of OHS PT. Semen Tonasa
        </div>
    </footer>
</div>
@endsection
