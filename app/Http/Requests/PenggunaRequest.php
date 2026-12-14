<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PenggunaRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->username)) {
            $this->merge(['username' => strtolower(trim($this->username))]);
        }
    }

    public function rules(): array
    {
        $account = $this->route('pengguna');

        return [
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($account)],
            'username' => ['required', 'string', 'regex:/^[a-z0-9._@-]{1,100}$/D', Rule::unique('users')->ignore($account)],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'active' => ['required', 'boolean'],
            'role' => ['required', 'string', Rule::in(array_keys(config('akses')))],
            'password' => [
                'bail', $account ? 'nullable' : 'required', 'string', 'min:8', 'confirmed',
                function ($attribute, $value, $fail) {
                    if (strlen($value) > 72) {
                        $fail('Password maksimal 72 byte.');
                    }
                },
            ],
            'permissions' => ['prohibited'],
            'roles' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Kolom :attribute wajib diisi.',
            'unique' => ':attribute sudah dipakai, termasuk oleh akun dalam arsip.',
            'email.email' => 'Format email tidak valid.',
            'username.regex' => 'Gunakan maksimal 100 karakter berupa huruf, angka, titik, garis bawah, @, atau tanda hubung.',
            'role.in' => 'Pilih salah satu dari empat role yang tersedia.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'prohibited' => 'Hak akses hanya ditentukan melalui satu role.',
        ];
    }
}
