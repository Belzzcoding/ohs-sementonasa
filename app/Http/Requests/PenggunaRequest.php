<?php

namespace App\Http\Requests;

use App\AturanPassword;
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
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($account),
                ...($account?->is($this->user()) ? [Rule::in([$account->email])] : [])],
            'username' => ['required', 'string', 'regex:/^[a-z0-9._@-]{1,100}$/D', Rule::unique('users')->ignore($account)],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'active' => ['required', 'boolean'],
            'role' => ['required', 'string', Rule::in(array_keys(config('akses')))],
            'password' => $account?->is($this->user())
                ? ['prohibited']
                : ['bail', $account ? 'nullable' : 'required', ...AturanPassword::baru(), 'confirmed'],
            'current_password' => $account && $this->filled('password')
                ? AturanPassword::saatIni()
                : ['nullable'],
            'permissions' => ['prohibited'],
            'roles' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Kolom :attribute wajib diisi.',
            'unique' => ':attribute sudah dipakai, termasuk oleh akun dalam arsip.',
            'email.in' => 'Gunakan Edit profil untuk mengubah email sendiri.',
            'email.email' => 'Format email tidak valid.',
            'username.regex' => 'Gunakan maksimal 100 karakter berupa huruf, angka, titik, garis bawah, @, atau tanda hubung.',
            'role.in' => 'Pilih salah satu dari empat role yang tersedia.',
            'password.prohibited' => 'Gunakan Keamanan akun untuk mengganti password sendiri.',
            'current_password.required' => 'Konfirmasi dengan password Super Admin saat ini.',
            'current_password.current_password' => 'Password Super Admin tidak sesuai.',
            'password.min' => 'Password minimal :min karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'prohibited' => 'Hak akses hanya ditentukan melalui satu role.',
        ];
    }
}
