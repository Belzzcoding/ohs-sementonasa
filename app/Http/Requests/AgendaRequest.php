<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AgendaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->isMethod('post') ? 'data.create' : 'data.update');
    }

    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:200'],
            'jenis_kegiatan' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'mulai_pada' => ['required', 'date'],
            'selesai_pada' => ['required', 'date', 'after:mulai_pada'],
            'lokasi' => ['required', 'string', 'max:255'],
            'abaikan_benturan' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Kolom :attribute wajib diisi.',
            'max' => 'Kolom :attribute maksimal :max karakter.',
            'selesai_pada.after' => 'Waktu selesai harus setelah waktu mulai.',
        ];
    }

    public function attributes(): array
    {
        return [
            'judul' => 'judul kegiatan',
            'jenis_kegiatan' => 'jenis kegiatan',
            'deskripsi' => 'deskripsi',
            'mulai_pada' => 'waktu mulai',
            'selesai_pada' => 'waktu selesai',
            'lokasi' => 'lokasi',
        ];
    }
}