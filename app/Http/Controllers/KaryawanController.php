<?php

namespace App\Http\Controllers;

use App\Exports\Excel;
use App\Models\Karyawan;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class KaryawanController extends Controller
{
    public function __invoke(): View
    {
        return view('karyawan.index', ['summary' => Karyawan::ringkasan()]);
    }

    public function daftar(Request $request): JsonResponse
    {
        $request->validate(['page' => ['required', 'integer', 'between:1,10000']]);
        $page = $this->daftarTerpilih($request)->paginate(25);

        return response()->json([
            'rows' => $page->items(), 'total' => $page->total(), 'from' => $page->firstItem(),
            'to' => $page->lastItem(), 'next' => $page->hasMorePages(),
        ]);
    }

    public function ekspor(Request $request): BinaryFileResponse
    {
        $baris = $this->daftarTerpilih($request)->cursor()->map(fn ($row) => [
            $row->pers_no, $row->nama, $row->jabatan, $row->departemen,
            $row->tanggal_pensiun && $row->tanggal_pensiun !== '9999-12-31'
                ? CarbonImmutable::parse($row->tanggal_pensiun) : null,
        ]);

        return Excel::unduh('karyawan', $request->input('periode'), [
            'No. Personel' => 19, 'Nama Karyawan' => 36, 'Jabatan' => 43, 'Departemen' => 46, 'Tanggal Pensiun' => 23,
        ], $baris);
    }

    private function daftarTerpilih(Request $request): Builder
    {
        $data = $request->validate([
            'periode' => ['required', 'date_format:Y-m'],
            'departemen' => ['nullable', 'string', 'max:180'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $query = Karyawan::where('periode', $data['periode']);
        if (filled($data['departemen'] ?? null)) {
            $query->where('departemen', $data['departemen']);
        }
        if (filled($data['q'] ?? null)) {
            $like = '%'.strtr($data['q'], ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(function ($query) use ($like) {
                foreach (['nama', 'pers_no', 'jabatan'] as $kolom) {
                    $query->orWhereRaw("$kolom LIKE ? ESCAPE '!'", [$like]);
                }
            });
        }

        return $query->select(['pers_no', 'nama', 'jabatan', 'departemen', 'tanggal_pensiun'])
            ->orderBy('departemen')->orderBy('nama')->orderBy('pers_no');
    }
}
