<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nama_lengkap' => 'M. Alianto M.',
            'username' => 'm.alianto',
            'email' => 'm.alianto@sig.id',
            'password' => Hash::make('admin123'),
            'active' => true,
            'session_version' => 0,
        ];
    }
}
