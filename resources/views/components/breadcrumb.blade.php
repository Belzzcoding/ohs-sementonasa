@props(['items'])
<nav aria-label="Breadcrumb">
    <ol class="flex flex-wrap items-center gap-1.5 text-[13px] text-slate-500">
        @foreach ($items as $label => $url)
            <li class="inline-flex items-center gap-1.5">
                @unless($loop->first)<i data-lucide="chevron-right" class="size-3.5 text-slate-400"></i>@endunless
                @if($url)
                    <a href="{{ $url }}" class="hover:text-blue-700">{{ $label }}</a>
                @else
                    <span @if($loop->last) aria-current="page" class="font-medium text-slate-800" @endif>{{ $label }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
