<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KaryawanController extends Controller
{
    public function __invoke(): View
    {
        return view('karyawan.index', ['summary' => Karyawan::ringkasan()]);
    }

    public function daftar(Request $request): JsonResponse
    {
        $data = $request->validate([
            'periode' => ['required', 'date_format:Y-m'],
            'departemen' => ['nullable', 'string', 'max:180'],
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['required', 'integer', 'between:1,10000'],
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

        $page = $query->orderBy('departemen')->orderBy('nama')->orderBy('pers_no')
            ->paginate(25, ['pers_no', 'nama', 'jabatan', 'departemen', 'tanggal_pensiun']);

        return response()->json([
            'rows' => $page->items(), 'total' => $page->total(), 'from' => $page->firstItem(),
            'to' => $page->lastItem(), 'next' => $page->hasMorePages(),
        ]);
    }
}
