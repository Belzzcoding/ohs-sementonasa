<?php

namespace App\Imports;

use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use ZipArchive;

abstract class PembacaExcel implements IReadFilter
{
    private const MAX_ENTRI = 1000;

    private const MAX_BYTE = 32 * 1024 * 1024;

    protected function pembaca(string $path): Xlsx
    {
        $this->periksaArsip($path);

        return (new Xlsx)->setReadFilter($this)->setReadEmptyCells(false);
    }

    private function periksaArsip(string $path): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            $this->gagal('File bukan workbook XLSX yang valid.');
        }

        try {
            if ($zip->numFiles > self::MAX_ENTRI) {
                $this->gagal('Workbook melebihi batas 1.000 entri.');
            }

            $size = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = $zip->statIndex($i);
                if ($entry === false) {
                    $this->gagal('Isi workbook tidak dapat diperiksa.');
                }
                $size += $entry['size'];
                if ($size > self::MAX_BYTE) {
                    $this->gagal('Ukuran isi workbook melebihi 32 MB.');
                }
            }
        } finally {
            $zip->close();
        }
    }

    protected function gagal(string|array $pesan): never
    {
        throw ValidationException::withMessages(['file' => $pesan]);
    }
}
