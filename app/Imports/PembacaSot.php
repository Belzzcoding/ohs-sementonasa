<?php

namespace App\Imports;

use DateTimeImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;

class PembacaSot extends PembacaExcel
{
    private const KOLOM = [
        'A' => 'No', 'B' => 'No. Document', 'D' => 'Tanggal Observasi', 'F' => 'Observer',
        'L' => 'Departemen', 'M' => 'Workgroup', 'N' => 'Lokasi', 'O' => 'Type', 'P' => 'Kategori Unsafe',
    ];

    public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
    {
        return (isset(self::KOLOM[$columnAddress]) || $columnAddress === 'Q') && $row <= 10001;
    }

    public function baca(UploadedFile $file, string $periode): array
    {
        $path = $file->getPathname();
        $reader = $this->pembaca($path);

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

    private function rekap(Worksheet $sheet, string $periode): array
    {
        foreach (self::KOLOM as $col => $label) {
            $header = Str::squish((string) $sheet->getCell($col.'1')->getValue());
            if (strcasecmp($header, $label) !== 0) {
                $this->gagal("Kolom {$col}1 harus berjudul «{$label}». Gunakan ekspor Visible Safety Leadership.");
            }
        }

        $adaBahaya = strcasecmp(Str::squish((string) $sheet->getCell('Q1')->getValue()), 'Danger Description') === 0;
        $temuan = $data = $errors = $nomor = [];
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
                if (Str::lower($row['P']) === 'tidak aman') {
                    $bahaya = $adaBahaya ? $sheet->getCell('Q'.$i) : null;
                    if ($bahaya?->isFormula() || mb_strlen((string) $bahaya?->getValue()) > 2000) {
                        $this->gagal('Kolom Q harus berupa teks maksimal 2.000 karakter.');
                    }
                    $temuan[] = $this->temuan($row, $i, Str::squish((string) $bahaya?->getValue()));
                }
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

        $hasil = array_map($this->ringkas(...), $data);
        $hasil['']['temuan'] = $temuan;

        return $hasil;
    }

    private function temuan(array $row, int $baris, string $bahaya): array
    {
        // Baris hanya petunjuk pencarian di Excel. Nama tidak disimpan sebagai kolom.
        $identitas = [$row['B'], $row['D'], Str::lower($row['F']), $row['L'], $row['M'], $row['N'], $row['O'], $bahaya];

        return [
            'sidik' => hash('sha256', json_encode($identitas, JSON_THROW_ON_ERROR)),
            'baris' => $baris, 'tanggal' => $row['D'], 'dokumen' => $row['B'],
            'departemen' => $row['L'] === '-' ? 'Departemen belum terdata' : $row['L'],
            'workgroup' => $row['M'], 'lokasi' => $row['N'], 'bahaya' => $bahaya === '' ? null : $bahaya,
        ];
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
}
