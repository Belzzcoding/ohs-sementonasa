<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImporBulananRequest extends FormRequest
{
    // Izin impor tetap diperiksa oleh middleware masing-masing grup route.
    public function rules(): array
    {
        return [
            'periode' => ['bail', 'required', 'string', 'date_format:Y-m', 'regex:/^20[0-9]{2}-(0[1-9]|1[0-2])$/D'],
            'file' => ['bail', 'required', 'file', 'max:5120', 'extensions:xlsx', 'mimes:xlsx'],
        ];
    }

    public function messages(): array
    {
        return [
            'periode.*' => 'Pilih periode dari Januari 2000 sampai Desember 2099.',
            'file.*' => 'Pilih file Excel .xlsx yang valid, maksimal 5 MB.',
        ];
    }
}
