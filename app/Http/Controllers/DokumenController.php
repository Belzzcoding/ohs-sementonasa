<?php

namespace App\Http\Controllers;

use App\Models\Dokumen;
use Illuminate\View\View;

class DokumenController extends Controller
{
    public function __invoke(): View
    {
        $groups = Dokumen::katalog();
        $total = array_sum(array_map('count', $groups));

        return view('dokumen.index', compact('groups', 'total'));
    }
}
