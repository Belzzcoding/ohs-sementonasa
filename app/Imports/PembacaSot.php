<?php

namespace App\Imports;

use DateTimeImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;
use ZipArchive;

class PembacaSot implements IReadFilter
{
    private const KOLOM = [
        'A' => 'No', 'B' => 'No. Document', 'D' => 'Tanggal Observasi', 'F' => 'Observer',
        'L' => 'Departemen', 'M' => 'Workgroup', 'N' => 'Lokasi', 'O' => 'Type', 'P' => 'Kategori Unsafe',
    ];

    public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
    {
        return isset(self::KOLOM[$columnAddress]) && $row <= 10001;
    }

    public function baca(UploadedFile $file, string $periode): array
    {
        $path = $file->getPathname();
        $this->periksaArsip($path);
        $reader = new Xlsx;
        $reader->setReadFilter($this)->setReadEmptyCells(false);
        try {
            $sheets = $reader->listWorksheetInfo($path);
            if (count($sheets) !== 1) {
                $this->gagal('Gunakan file ekspor bulanan dengan satu sheet temuan.');
            }
            $nama = $sheets[0]['worksheetName'];
            if (preg_match('/^\d{4}-\d{2}$/D', $nama) && $nama !== $periode) {
                $this->gagal("Periode sheet $nama berbeda dari bulan yang dipilih.");
            }
            if ($sheets[0]['totalRows'] > 10001) {
                $this->gagal('Sheet terlalu panjang. Periksa baris kosong di akhir file.');
            }
            $book = $reader->load($path);

            return $this->rekap($book->getSheet(0), $periode);
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable) {
            $this->gagal('Excel tidak dapat dibaca. Pastikan format .xlsx valid dan tanpa sandi.');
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
            $this->gagal('File bukan workbook XLSX yang valid.');
        }
        try {
            $size = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $size += $zip->statIndex($i)['size'];
                if ($size > 32 * 1024 * 1024 || $i >= 1000) {
                    $this->gagal('Ukuran isi workbook melebihi batas 32 MB atau 1.000 entri.');
                }
            }
        } finally {
            $zip->close();
        }
    }

    private function rekap(Worksheet $sheet, string $periode): array
    {
        foreach (self::KOLOM as $col => $label) {
            $header = Str::squish((string) $sheet->getCell($col.'1')->getValue());
            if (strcasecmp($header, $label) !== 0) {
                $this->gagal("Kolom {$col}1 harus berjudul «{$label}». Gunakan ekspor Visible Safety Leadership.");
            }
        }

        $data = $errors = $nomor = [];
        $last = $sheet->getHighestDataRow();
        $calendar = $sheet->getParent()->getExcelCalendar();
        for ($i = 2; $i <= $last; $i++) {
            try {
                $row = [];
                foreach (self::KOLOM as $col => $label) {
                    $cell = $sheet->getCell($col.$i);
                    if ($cell->isFormula() || in_array($cell->getDataType(), [DataType::TYPE_ERROR, DataType::TYPE_BOOL], true)) {
                        $this->gagal("Kolom $col berisi rumus atau galat.");
                    }
                    $v = $cell->getValue();
                    if ($col === 'D' && (is_int($v) || is_float($v)) && $v >= 1 && $v < 2958466) {
                        $v = Date::excelToDateTimeObject($v, 'Asia/Makassar', $calendar)->format('Y-m-d');
                    }
                    $row[$col] = Str::squish((string) $v);
                }
                if (implode('', $row) === '') {
                    continue;
                }
                $this->validasi($row, $periode);
                if (isset($nomor[$row['A']])) {
                    $this->gagal("No pada kolom A berulang dari baris {$nomor[$row['A']]}.");
                }
                $nomor[$row['A']] = $i;
                $this->catat($data, $row);
            } catch (ValidationException $e) {
                $errors[] = "Baris $i · ".$e->errors()['file'][0];
                if (count($errors) >= 12) {
                    break;
                }
            }
        }
        if ($errors) {
            throw ValidationException::withMessages(['file' => $errors]);
        }
        if (! $data) {
            $this->gagal('Tidak ada temuan di sheet ini.');
        }

        return array_map($this->ringkas(...), $data);
    }

    private function validasi(array $row, string $periode): void
    {
        foreach (self::KOLOM as $col => $label) {
            if ($row[$col] === '' || mb_strlen($row[$col]) > 255) {
                $this->gagal("Kolom $col ($label) wajib diisi, maksimal 255 karakter.");
            }
        }
        $tanggal = DateTimeImmutable::createFromFormat('!Y-m-d', $row['D']);
        if (! $tanggal || $tanggal->format('Y-m-d') !== $row['D'] || $tanggal->format('Y-m') !== $periode) {
            $this->gagal("Tanggal Observasi di kolom D harus valid dan termasuk periode $periode.");
        }
        if (! in_array(Str::lower($row['O']), ['sot - safety observation tour', 'to - task observation'], true)) {
            $this->gagal('Type di kolom O harus SOT atau TO sesuai ekspor.');
        }
        if (! in_array(Str::lower($row['P']), ['aman', 'tidak aman'], true)) {
            $this->gagal('Kategori Unsafe di kolom P harus Aman atau Tidak Aman.');
        }
        if ($row['F'] === '-') {
            $this->gagal('Nama Observer di kolom F tidak tersedia.');
        }
    }

    private function catat(array &$data, array $row): void
    {
        $dept = $row['L'] === '-' ? 'Departemen belum terdata' : $row['L'];
        $nama = Str::lower($row['F']);
        $unsafe = Str::lower($row['P']) === 'tidak aman';

        // Pengamat dihitung ulang pada setiap cakupan. Nomor dokumen dapat memuat banyak temuan.
        foreach (['', $row['N']] as $loc) {
            $data[$loc] ??= ['nama' => [], 'departemen' => [], 'workgroup' => [], 'dokumen' => [], 'to' => 0];
            $data[$loc]['nama'][$nama] = true;
            $data[$loc]['departemen'][$dept][$nama] = true;
            $data[$loc]['workgroup'][$row['M']] ??= [0, 0];
            $data[$loc]['workgroup'][$row['M']][(int) $unsafe]++;
            if ($unsafe) {
                $data[$loc]['dokumen'][$dept][$row['B']] = $row['B'];
            }
            if (Str::startsWith(Str::lower($row['O']), 'to ')) {
                $data[$loc]['to']++;
            }
        }
    }

    private function ringkas(array $scope): array
    {
        $departemen = array_map('count', $scope['departemen']);

        $workgroup = $scope['workgroup'];

        return [
            'total' => [
                'aktual' => count($scope['nama']),
                'aman' => array_sum(array_column($workgroup, 0)),
                'tidak_aman' => array_sum(array_column($workgroup, 1)),
                'to' => $scope['to'],
            ],
            'departemen' => $departemen, 'workgroup' => $workgroup,
            'dokumen' => array_map('array_values', $scope['dokumen']),
        ];
    }

    private function gagal(string $pesan): never
    {
        throw ValidationException::withMessages(['file' => $pesan]);
    }
}
