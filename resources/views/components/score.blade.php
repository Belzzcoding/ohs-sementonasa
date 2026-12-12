@props([
    'value',
    'previous',
    'month',
    'target' => 100
])

@php
    $ok = $value >= $target;

    $delta = round(
        $value - ($previous ?? $value),
        1
    );

    $fmt = fn($number) => str_replace(
        '.',
        ',',
        (string) round($number, 1)
    );

    $trendIcon = match (true) {
        $delta > 0 => 'arrow-up-right',
        $delta < 0 => 'arrow-down-right',
        default => 'minus',
    };
@endphp

{{-- Nilai skor --}}
<span
    {{ $attributes->class(
        'block font-bold tracking-tight text-slate-900'
    ) }}>

    {{ $fmt($value) }}<span
        class="ml-1 text-[55%] font-semibold text-slate-500"
    >%</span>
</span>

{{-- Status dan tren --}}
<span class="flex flex-wrap items-center gap-2 text-xs">
    {{-- Badge status --}}
    <span
        @class([
            'inline-flex items-center gap-1.5',
            'rounded-full px-2.5 py-1 font-semibold',

            'bg-green-100 text-green-800' => $ok,
            'bg-red-100 text-red-800' => !$ok,
        ])>

        <span
            @class([
                'size-2 rounded-full',
                'bg-green-600' => $ok,
                'bg-red-600' => !$ok,
            ])></span>
        {{ $ok ? 'Tercapai' : 'Belum tercapai' }}
    </span>

    {{-- Perbandingan bulan sebelumnya --}}
    @if ($previous !== null)
        <span class="inline-flex items-center gap-1 text-slate-500">
            <i data-lucide="{{ $trendIcon }}" class="size-3.5"></i>

            @if ($delta == 0)
                Tetap
            @else
                {{ $delta > 0 ? '+' : '' }}{{ $fmt($delta) }} poin
            @endif

            vs {{ $month }}
        </span>
    @endif
</span>
