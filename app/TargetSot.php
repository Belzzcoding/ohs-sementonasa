<?php

namespace App;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class TargetSot
{
    public static function daftar(array $aktual, array $target): array
    {
        $daftar = $aktual + array_fill_keys(array_keys($target), 0);
        ksort($daftar, SORT_NATURAL | SORT_FLAG_CASE);

        return $daftar;
    }

    public static function baca(array $input, array $daftar): array
    {
        $angka = ['nullable', 'integer', 'between:1,999999'];
        $data = validator($input, [
            'perusahaan' => ['present', ...$angka],
            'target' => ['present', 'array', 'size:'.count($daftar)],
            'target.*' => $angka,
            'tambahan' => ['sometimes', 'array', 'max:100'],
            'tambahan.*' => ['array:nama,jumlah'],
            'tambahan.*.nama' => ['required', 'string', 'max:255'],
            'tambahan.*.jumlah' => ['required', ...$angka],
        ], [
            'perusahaan.*' => 'Isi target perusahaan dengan bilangan bulat 1 sampai 999.999 atau kosongkan.',
            'target.*.integer' => 'Masukkan target dalam bilangan bulat.',
            'target.*.between' => 'Target harus berupa bilangan bulat 1 sampai 999.999 atau dikosongkan.',
            'target.size' => 'Daftar departemen tidak lengkap. Muat ulang halaman.',
            'tambahan.*.nama.*' => 'Isi nama departemen tambahan, maksimal 255 karakter.',
            'tambahan.*.jumlah.*' => 'Isi target departemen tambahan dengan bilangan bulat 1 sampai 999.999.',
        ])->validate();

        $target = $nama = [];
        foreach ($daftar as $dept => $aktual) {
            $key = hash('sha256', (string) $dept);
            if (! array_key_exists($key, $data['target'])) {
                throw ValidationException::withMessages(['target' => 'Daftar departemen berubah. Muat ulang halaman.']);
            }
            if ($data['target'][$key] !== null) {
                $target[$dept] = (int) $data['target'][$key];
            }
            $nama[Str::lower((string) $dept)] = true;
        }
        foreach ($data['tambahan'] ?? [] as $row) {
            $dept = Str::squish($row['nama']);
            $key = Str::lower($dept);
            if ($dept === '' || $dept === '-' || isset($nama[$key])) {
                throw ValidationException::withMessages(['target' => 'Nama departemen tambahan kosong atau sudah terdaftar.']);
            }
            $nama[$key] = true;
            $target[$dept] = (int) $row['jumlah'];
        }

        return [
            'target_departemen' => json_encode((object) $target, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'target_perusahaan' => $data['perusahaan'] === null ? null : (int) $data['perusahaan'],
        ];
    }
}
