@props(['unik', 'perusahaan' => null, 'aktual', 'target', 'terkunci' => false])
@php
    $input = 'min-w-0 w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm focus:border-blue-500 focus:outline-2 focus:outline-blue-100 disabled:bg-slate-100';
    $grid = 'grid items-center gap-2 px-3 py-2 sm:grid-cols-[minmax(0,1fr)_5rem_7rem_6rem] grid-cols-3';
    $angka = fn($v) => is_scalar($v) ? $v : '';
    $isian = fn($key, $default) => $terkunci || $errors->has('versi') ? $default : old($key, $default);
    $baru = $isian('tambahan', []);
    $baru = is_array($baru) ? $baru : [];
@endphp
<fieldset id="target-sot" @disabled($terkunci) class="min-w-0 text-sm">
    <legend class="text-lg font-semibold">Target pengamat</legend>
    <p class="mt-1 mb-4 text-slate-600">Kosongkan jika belum ada target. Realisasi dihitung dari jumlah pengamat unik dibagi target.</p>
    <div class="{{ $grid }} mb-4 rounded-xl border border-blue-100 bg-blue-50" data-aktual="{{ $unik }}">
        <label for="perusahaan" class="font-semibold max-sm:col-span-3">Seluruh perusahaan
            <span class="block text-xs font-normal text-slate-600">Target tersendiri untuk nama unik lintas departemen.</span>
        </label>
        <span class="text-right text-xs text-slate-600 sm:hidden">Aktual</span>
        <span class="text-right text-xs text-slate-600 sm:hidden">Target</span>
        <span class="text-right text-xs text-slate-600 sm:hidden">Realisasi</span>
        <span class="text-right">{{ number_format($unik,0,',','.') }}</span>
        <input id="perusahaan" class="{{ $input }} text-right" name="perusahaan" type="number" min="1" max="999999" placeholder="–" value="{{ $angka($isian('perusahaan', $perusahaan)) }}">
        <output class="text-right font-semibold">{{ $perusahaan ? number_format($unik*100/$perusahaan,1,',','.').'%' : '–' }}</output>
    </div>
    <div class="overflow-hidden rounded-xl border border-slate-200">
        <div class="{{ $grid }} bg-slate-100 text-right text-xs font-semibold text-slate-600">
            <span class="hidden text-left sm:block">Departemen</span><span>Aktual</span><span>Target</span><span>Realisasi</span>
        </div>
        @foreach (\App\TargetSot::daftar($aktual, $target) as $dept => $jumlah)
            @php
                $key = hash('sha256', (string) $dept);
                $nilai = $angka($isian('target.'.$key, $target[$dept] ?? ''));
            @endphp
            <div data-aktual="{{ $jumlah }}" class="{{ $grid }} border-t border-slate-100 hover:bg-slate-50">
                <label for="t-{{ $key }}" class="max-sm:col-span-3 wrap-anywhere">{{ $dept }}
                    @if (!isset($aktual[$dept]))
                        <span class="block text-xs text-amber-800">Tidak ada di file bulan ini. Kosongkan target untuk menghapus baris.</span>
                    @endif
                </label>
                <span class="text-right tabular-nums">{{ number_format($jumlah,0,',','.') }}</span>
                <input id="t-{{ $key }}" class="{{ $input }} text-right" name="target[{{ $key }}]" type="number" min="1" max="999999" placeholder="–" value="{{ $nilai }}">
                <output class="text-right font-semibold tabular-nums">{{ is_numeric($nilai) && $nilai > 0 ? number_format($jumlah*100/$nilai,1,',','.').'%' : '–' }}</output>
            </div>
        @endforeach
    </div>
    @unless ($terkunci)
        <div id="tambahan-sot" data-old="{{ json_encode($baru) }}"></div>
        <template id="baris-sot">
            <div data-aktual="0" class="{{ $grid }} mt-2 rounded-lg bg-slate-50">
                <input class="{{ $input }} max-sm:col-span-3" aria-label="Nama departemen tambahan" placeholder="Nama departemen tanpa observasi" maxlength="255" required>
                <span class="text-right">0</span>
                <input class="{{ $input }} text-right" aria-label="Target tambahan" type="number" min="1" max="999999" required>
                <output class="text-right font-semibold">–</output>
                <button type="button" class="w-fit text-xs font-semibold text-red-700 hover:underline">Hapus</button>
            </div>
        </template>
        <button type="button" id="tambah-sot" class="mt-4 font-semibold text-blue-700 hover:underline">+ Tambah departemen tanpa observasi</button>
    @endunless
</fieldset>
