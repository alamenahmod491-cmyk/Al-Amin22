<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RolePermissionSeeder::class, ReferenceSeeder::class]);

        // The first admin comes from environment variables so no credential is committed to source control.
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');
        if ($email && $password) {
            User::updateOrCreate(['email' => $email], [
                'name' => env('ADMIN_NAME', 'Administrator'), 'password' => $password,
                'role_id' => Role::where('name', 'super_admin')->value('id'), 'is_active' => true,
            ]);
        }
    }
}
