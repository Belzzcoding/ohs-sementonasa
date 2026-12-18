<?php

namespace App\Exports;

use App\Aktivitas;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;

final class Pdf
{
    public static function unduh(string $modul, string $periode, array $data): Response
    {
        $opsi = new Options;
        $opsi->setIsRemoteEnabled(false);
        $opsi->setIsPhpEnabled(false);
        $opsi->setIsJavascriptEnabled(false);
        $angka = fn ($n, $digit = 0) => $n === null ? '–' : number_format($n, $digit, ',', '.');
        $persen = fn ($n, $target) => $target ? $angka(100 * $n / $target, 1).'%' : '–';
        $pdf = new Dompdf($opsi);
        $pdf->setPaper('A4');
        $pdf->loadHtml(view("ekspor.$modul", $data + compact('angka', 'persen'))->render(), 'UTF-8');
        $pdf->render();
        $font = $pdf->getFontMetrics()->getFont('DejaVu Sans');
        $pdf->getCanvas()->page_text(490, 808, '{PAGE_NUM} / {PAGE_COUNT}', $font, 9, [0.3, 0.4, 0.5]);
        $bytes = $pdf->output();

        Aktivitas::ekspor($modul, $periode, 'PDF');

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="ohs-'.$modul.'-'.$periode.'.pdf"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
