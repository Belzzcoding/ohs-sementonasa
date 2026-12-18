<?php

namespace App\Exports;

use App\Aktivitas;
use DateTimeInterface;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Cell\DateTimeCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\AutoFilter;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

final class Excel
{
    /** @param array<string,int> $kolom Judul dan lebar kolom dalam urutan yang sama dengan baris. */
    public static function unduh(string $modul, string $periode, array $kolom, iterable $baris): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'ohs-');
        abort_if($path === false, 500, 'Penyimpanan sementara tidak tersedia.');
        try {
            $jumlah = self::tulis($path, $modul, $kolom, $baris);
            if (! $jumlah) {
                throw ValidationException::withMessages(['ekspor' => 'Tidak ada data untuk filter ini. Periksa kembali filter.']);
            }

            $file = response()->download($path, "ohs-$modul-$periode.xlsx", [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'X-Content-Type-Options' => 'nosniff',
            ])->deleteFileAfterSend(true);
            $file->headers->set('Cache-Control', 'private, no-store');
            Aktivitas::ekspor($modul, $periode, "Excel · $jumlah baris");

            return $file;
        } catch (Throwable $e) {
            if (is_file($path)) {
                unlink($path);
            }
            throw $e;
        }
    }

    private static function tulis(string $path, string $modul, array $kolom, iterable $baris): int
    {
        $writer = new Writer;
        $writer->openToFile($path);
        try {
            $sheet = $writer->getCurrentSheet();
            $sheet->setName(ucfirst($modul))->setSheetView((new SheetView)->setFreezeRow(2)->setShowGridLines(false));
            foreach (array_values($kolom) as $i => $lebar) {
                $sheet->setColumnWidth($lebar, $i + 1);
            }
            $header = (new Style)->setFontBold()->setFontColor('FFFFFF')->setBackgroundColor('173566');
            $writer->addRow(Row::fromValues(array_keys($kolom), $header));
            $warna = [(new Style)->setBackgroundColor('EFF6FF'), (new Style)->setBackgroundColor('FFFFFF')];
            $tanggal = $modul === 'aktivitas' ? 'dd/mm/yyyy hh:mm:ss' : 'dd/mm/yyyy';
            $jumlah = 0;
            foreach ($baris as $values) {
                if (++$jumlah > 1048575) {
                    throw ValidationException::withMessages(['ekspor' => 'Batas baris Excel terlampaui. Persempit filter.']);
                }
                $style = $warna[$jumlah % 2];
                $cells = [];
                foreach ($values as $value) {
                    // Sel teks mempertahankan nol awal dan tidak menjalankan rumus dari data impor.
                    $cells[] = $value instanceof DateTimeInterface
                        ? new DateTimeCell($value, (clone $style)->setFormat($tanggal))
                        : new StringCell((string) $value, $style);
                }
                $writer->addRow(new Row($cells));
            }
            $sheet->setAutoFilter(new AutoFilter(0, 1, count($kolom) - 1, $jumlah + 1));

            return $jumlah;
        } finally {
            $writer->close();
        }
    }
}
