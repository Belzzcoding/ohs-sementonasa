<div id="ohs-toast" role="status" aria-live="polite" aria-atomic="true" hidden
    class="fixed right-4 bottom-4 z-50 flex max-w-[calc(100%-2rem)] items-center gap-3 rounded-xl bg-slate-900 px-4 py-3 text-sm text-white shadow-lg sm:max-w-md">
    <i data-lucide="info" class="size-5 shrink-0 text-blue-300"></i>
    <span>{{ session('status') }}</span>
    <button type="button" aria-label="Tutup notifikasi" class="rounded p-1 hover:bg-white/15">
        <i data-lucide="x" class="size-4"></i>
    </button>
</div>
