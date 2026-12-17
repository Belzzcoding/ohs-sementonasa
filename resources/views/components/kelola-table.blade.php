@props(['columns', 'placeholder'])
<div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-slate-50/60 px-4 py-4 sm:px-6">
    <label class="relative w-full sm:w-80">
        <span class="sr-only">Cari dalam tabel</span>
        <i data-lucide="search" class="pointer-events-none absolute top-3 left-3 size-4 text-slate-500"></i>
        <input id="list-search" type="search" autocomplete="off" placeholder="{{ $placeholder }}"
            class="h-10 w-full rounded-lg border border-slate-300 bg-white pr-3 pl-9 text-sm">
    </label>
    <span id="list-count" role="status" class="text-[13px] text-slate-600"></span>
</div>
<div class="overflow-x-auto">
    <table id="kelola-table" class="w-full min-w-170 text-left text-sm">
        <caption class="sr-only">@yield('heading')</caption>
        <thead class="border-y border-slate-200 bg-slate-100 text-[13px] text-slate-600">
            <tr>
                @foreach ($columns as $column)
                    <th scope="col">{{ $column }}</th>
                @endforeach
                <th scope="col" class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">{{ $slot }}</tbody>
    </table>
</div>
<div id="list-empty" hidden class="p-8 text-center text-sm text-slate-600">
    <p></p>
    <button type="button" class="ohs-btn mt-3">Reset pencarian</button>
</div>
<nav id="list-pages" hidden aria-label="Halaman data" class="flex items-center justify-end gap-2 border-t border-slate-200 p-4">
    <button id="list-prev" type="button" class="ohs-btn">Sebelumnya</button>
    <button id="list-next" type="button" class="ohs-btn">Berikutnya</button>
</nav>
