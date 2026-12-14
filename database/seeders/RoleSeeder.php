<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(PermissionRegistrar $registrar): void
    {
        $registrar->forgetCachedPermissions();

        DB::transaction(function () {
            $roles = config('akses');
            foreach (array_unique(array_merge(...array_values($roles))) as $ability) {
                Permission::findOrCreate($ability, 'web');
            }

            foreach ($roles as $name => $abilities) {
                Role::findOrCreate($name, 'web')->syncPermissions($abilities);
            }

            // Pertahankan pilihan role pada akun yang sudah dikonfigurasi.
            User::doesntHave('roles')->eachById(fn (User $user) => $user->assignRole('Viewer'));
        });

        $registrar->forgetCachedPermissions();
    }
}
