<?php

namespace App\Imports;

use DateTimeImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;
use ZipArchive;

class PembacaKaryawan implements IReadFilter
{
    private const KOLOM = ['B' => 'Pers.No.', 'E' => 'Personnel Number', 'F' => 'Position', 'J' => 'TXT_DEPT', 'R' => 'Date'];

    private const BATAS = 10000;

    public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
    {
        return isset(self::KOLOM[$columnAddress]) && $row <= self::BATAS + 21;
    }

    public function baca(UploadedFile $file): array
    {
        $path = $file->getPathname();
        $this->periksaArsip($path);
        $reader = new Xlsx;
        $reader->setLoadSheetsOnly(['ST'])->setReadFilter($this)->setReadEmptyCells(false);

        try {
            $info = collect($reader->listWorksheetInfo($path))->firstWhere('worksheetName', 'ST');
            if (! $info) {
                $this->gagal('Sheet ST tidak ditemukan.');
            }
            if ($info['totalRows'] > self::BATAS + 20) {
                $this->gagal('Sheet ST terlalu panjang. Hapus baris kosong di akhir file atau periksa batas 10.000 karyawan.');
            }
            $book = $reader->load($path);
            $sheet = $book->getSheetByName('ST');
            if (! $sheet) {
                $this->gagal('Tidak dapat membaca sheet ST.');
            }

            return $this->baris($sheet);
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable) {
            $this->gagal('Workbook tidak dapat dibaca. Gunakan file .xlsx tanpa sandi dan periksa formatnya.');
        } finally {
            if (isset($book)) {
                $book->disconnectWorksheets();
            }
        }
    }

    private function periksaArsip(string $path): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            $this->gagal('Isi file bukan workbook XLSX yang valid.');
        }
        try {
            $size = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $size += $zip->statIndex($i)['size'];
                if ($size > 32 * 1024 * 1024 || $i >= 1000) {
                    $this->gagal('Workbook terlalu besar setelah dibuka. Gunakan file yang hanya berisi sheet ST.');
                }
            }
        } finally {
            $zip->close();
        }
    }

    private function header(Worksheet $sheet): int
    {
        $normal = fn ($s) => preg_replace('/[^a-z0-9]/', '', strtolower((string) $s));
        for ($i = 1; $i <= 20; $i++) {
            foreach (self::KOLOM as $col => $label) {
                if ($normal($sheet->getCell($col.$i)->getValue()) !== $normal($label)) {
                    continue 2;
                }
            }

            return $i;
        }
        $this->gagal('Header ST tidak cocok. Periksa B Pers.No., E Personnel Number, F Position, J TXT_DEPT dan R Date pada 20 baris pertama.');
    }

    private function baris(Worksheet $sheet): array
    {
        $last = $sheet->getHighestDataRow();
        $header = $this->header($sheet);
        if ($last - $header > self::BATAS) {
            $this->gagal('Maksimal 10.000 baris data per periode.');
        }

        $rows = $seen = $errors = [];
        for ($i = $header + 1; $i <= $last; $i++) {
            $values = [];
            foreach (self::KOLOM as $col => $label) {
                $cell = $sheet->getCell($col.$i);
                if ($cell->isFormula() || in_array($cell->getDataType(), [DataType::TYPE_ERROR, DataType::TYPE_BOOL], true)) {
                    $errors[] = "Baris $i kolom $col harus berisi nilai biasa, tanpa rumus atau galat.";

                    continue 2;
                }
                $values[$col] = $this->teks($cell, $col);
            }
            if (! array_filter($values, fn ($s) => $s !== '')) {
                continue;
            }

            $id = $values['B'];
            if (! preg_match('/^[a-zA-Z0-9._-]{1,40}$/D', $id)) {
                $errors[] = "Baris $i kolom B berisi nomor personel kosong atau tidak valid.";

                continue;
            }
            $key = strtolower($id);
            if (isset($seen[$key])) {
                $errors[] = "Baris $i mengulang nomor personel di baris {$seen[$key]}.";

                continue;
            }
            $seen[$key] = $i;

            foreach (['E' => 255, 'F' => 255, 'J' => 180] as $col => $max) {
                if ($values[$col] === '' || mb_strlen($values[$col]) > $max) {
                    $errors[] = "Baris $i kolom $col wajib diisi, maksimal $max karakter.";

                    continue 2;
                }
            }

            $date = $this->tanggal($sheet->getCell('R'.$i));
            if ($date === false) {
                $errors[] = "Baris $i kolom R tidak valid. Gunakan tanggal Excel atau YYYY-MM-DD.";

                continue;
            }
            $rows[] = [
                'pers_no' => $id, 'nama' => $values['E'], 'jabatan' => $values['F'],
                'departemen' => $values['J'], 'tanggal_pensiun' => $date,
            ];
        }

        if ($errors) {
            $this->gagal([count($errors).' baris bermasalah. Tidak ada data yang disimpan.', ...array_slice($errors, 0, 12)]);
        }
        if (! $rows) {
            $this->gagal('Sheet ST tidak memiliki baris data.');
        }

        return $rows;
    }

    private function teks(Cell $cell, string $col): string
    {
        $raw = $cell->getValue();
        if ($col === 'B' && is_numeric($raw) && ! is_string($raw)) {
            if ($raw < 0 || $raw != floor($raw) || $raw >= 1e15) {
                return '';
            }
            $format = $cell->getStyle()->getNumberFormat()->getFormatCode();
            if (preg_match('/^0{1,40}$/D', $format)) {
                return str_pad((string) $raw, strlen($format), '0', STR_PAD_LEFT);
            }
        }

        return Str::squish((string) $raw);
    }

    private function tanggal(Cell $cell): string|false|null
    {
        $value = $cell->getValue();
        if (is_int($value) || is_float($value)) {
            $calendar = $cell->getWorksheet()->getParent()->getExcelCalendar();
            $mac = $calendar === Date::CALENDAR_MAC_1904;
            if ($value < ($mac ? 0 : 1) || $value >= ($mac ? 2957004 : 2958466) || (! $mac && floor($value) == 60)) {
                return false;
            }
            $value = Date::excelToDateTimeObject($value, 'Asia/Makassar', $calendar)->format('Y-m-d');
        }
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date && $date->format('Y-m-d') === $value && $value >= '1000-01-01' ? $value : false;
    }

    private function gagal(string|array $pesan): never
    {
        throw ValidationException::withMessages(['file' => $pesan]);
    }
}
