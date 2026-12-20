@props(['id', 'title'])
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title" {{ $attributes->class('ohs-drawer') }}>
    <div class="flex h-full flex-col">
        <header class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
            <h2 id="{{ $id }}-title" class="text-lg font-semibold">{{ $title }}</h2>
            <button type="button" data-dismiss aria-label="Tutup panel" class="rounded-lg p-2 hover:bg-slate-100">
                <i data-lucide="x" class="size-5"></i>
            </button>
        </header>
        <div class="min-h-0 flex-1 overflow-y-auto p-5">{{ $slot }}</div>
        @isset($footer)
            <footer class="flex flex-wrap justify-end gap-2 border-t border-slate-200 p-4">{{ $footer }}</footer>
        @endisset
    </div>
</dialog>
@if ($attributes->has('data-back'))
    <x-confirm-modal id="buang-isian" title="Buang perubahan?" confirm="Buang perubahan" cancel="Lanjutkan mengedit">
        Perubahan di formulir ini belum disimpan. Jika panel ditutup, perubahan akan hilang.
    </x-confirm-modal>
@endif
