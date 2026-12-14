<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class DokumenController extends Controller
{
    public function __invoke(): View
    {
        // Mengambil daftar dokumen dari penyimpanan lokal.
        $groups = array_filter(
            Storage::disk('local')->json('dokumen.json') ?? []
        );

        // Menghitung jumlah seluruh dokumen.
        $total = array_sum(array_map('count', $groups));

        $view = request()->routeIs('kelola.dokumen.index') ? 'kelola.dokumen.index' : 'dokumen.index';
        return view($view, compact('groups', 'total'));
    }
}
