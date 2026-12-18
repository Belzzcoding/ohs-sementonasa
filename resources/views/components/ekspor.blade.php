@props(['modul', 'filter' => []])
@can($modul.'.export')
    <form method="POST" action="{{ route('ekspor.'.$modul) }}" id="ekspor-{{ $modul }}"
        {{ $attributes->class(['flex flex-wrap items-center gap-2']) }}>
        @csrf
        @foreach ($filter as $key => $value)
            @if (filled($value))
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endif
        @endforeach
        <button class="ohs-btn" type="submit" @disabled($modul === 'karyawan')>
            <svg class="size-4 text-blue-700" viewBox="0 0 24 24" fill="none" aria-hidden="true"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 3v12m-5-5 5 5 5-5M4 15v4a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-4"/>
            </svg>
            Unduh {{ in_array($modul, ['sot', 'kpi']) ? 'PDF' : 'Excel' }}
        </button>
        @error('ekspor')<p role="alert" class="text-sm text-red-700">{{ $message }}</p>@enderror
    </form>
@endcan
