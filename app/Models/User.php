<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['nama_lengkap', 'username', 'email', 'jabatan', 'password'])]
#[Hidden(['password', 'remember_token', 'session_version'])]
class User extends Authenticatable
{
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    protected $primaryKey = 'id_user';

    protected static function booted(): void
    {
        // Berlaku juga untuk reset oleh Super Admin, ganti password dan penonaktifan.
        static::updating(function (User $user) {
            if ($user->isDirty(['email', 'email_verified_at', 'password', 'active', 'session_version'])) {
                DB::table(config('auth.passwords.users.table'))
                    ->whereIn('email', [$user->getOriginal('email'), $user->email])->delete();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'active' => 'boolean',
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'session_version' => 'integer',
        ];
    }
}
