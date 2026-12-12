<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// tambah akun melalui perintah artisan (terminal)
Artisan::command('ohs:user', function () {
    $data = [
        'nama_lengkap' => trim(
            $this->ask('Nama lengkap') ?? ''
        ),

        'email' => trim(
            $this->ask('Email') ?? ''
        ),

        'username' => strtolower(trim(
            $this->ask('Username') ?? ''
        )),

        'password' => $this->secret('Password'),
    ];

    $valid = validator($data, [
        'nama_lengkap' => [
            'required',
            'string',
            'max:255',
        ],

        'email' => [
            'required',
            'email',
            'max:255',
            'unique:users,email',
        ],

        'username' => [
            'required',
            'regex:/^[a-z0-9._@-]{1,100}$/D',
            'unique:users,username',
        ],

        'password' => [
            'required',
            'string',
            'min:12',
        ],
    ])->validate();

    if (strlen($valid['password']) > 72) {
        $this->error(
            'Batas password bcrypt adalah 72 byte.'
        );

        return 1;
    }

    \App\Models\User::create($valid);

    $this->info('Akun OHS berhasil dibuat.');

})->purpose('Membuat akun pengguna Dashboard OHS');
