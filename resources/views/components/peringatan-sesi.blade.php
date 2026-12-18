<dialog id="peringatan-sesi" aria-labelledby="judul-sesi" aria-describedby="pesan-sesi"
    class="m-auto w-[min(26rem,92vw)] rounded-2xl border border-slate-200 bg-white p-6 text-slate-900 shadow-xl backdrop:bg-slate-950/50"
    data-tab="{{ session('ohs_tab') }}" data-diam="{{ session('ohs_idle_at') }}" data-maksimal="{{ session('ohs_expires_at') }}"
    data-sekarang="{{ now()->timestamp }}" data-status="{{ route('akun.sesi') }}" data-aktivitas="{{ route('akun.aktivitas') }}"
    data-login="{{ route('login') }}">
    <div class="flex items-center gap-3">
        <span class="grid size-10 shrink-0 place-items-center rounded-full bg-amber-50 text-amber-700">
            <i data-lucide="triangle-alert" class="size-5"></i>
        </span>
        <h2 id="judul-sesi" class="text-lg font-semibold">Sesi akan berakhir</h2>
    </div>
    <p id="pesan-sesi" class="mt-4 text-sm leading-6 text-slate-600"></p>
    <p id="sisa-sesi" role="timer" class="my-5 text-center text-4xl font-semibold tabular-nums"></p>
    <form method="post" action="{{ route('logout') }}" class="flex flex-wrap justify-end gap-3">
        @csrf
        <button class="ohs-btn" type="submit">Logout</button>
        <button class="ohs-btn ohs-primary" id="lanjut-sesi" type="button" autofocus>Tetap aktif</button>
    </form>
</dialog>
