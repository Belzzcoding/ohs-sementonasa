<?php

namespace App\Http\Requests;

use App\Models\Dokumen;
use Illuminate\Foundation\Http\FormRequest;

class DokumenRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = $this->isMethod('post')
            ? 'data.create'
            : 'data.update';

        return $this->user()->can($permission);
    }

    public function rules(): array
    {
        return [
            'judul' => [
                'required',
                'string',
                'max:150',
            ],

            'grup' => [
                'required',
                'string',
                'max:100',
            ],

            'deskripsi' => [
                'nullable',
                'string',
                'max:500',
            ],

            'url' => Dokumen::aturanUrl(),

            'ikon' => [
                'required',
                'string',
                'max:50',
                'regex:/^[a-z0-9-]+$/D',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Kolom :attribute wajib diisi.',
            'max' => 'Kolom :attribute maksimal :max karakter.',
            'ikon.regex' => 'Format nama ikon tidak valid.',
        ];
    }

    public function attributes(): array
    {
        return [
            'judul' => 'judul dokumen',
            'grup' => 'grup dokumen',
            'deskripsi' => 'deskripsi',
            'url' => 'tautan dokumen',
            'ikon' => 'ikon',
        ];
    }
}
