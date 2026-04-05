<?php

namespace Database\Seeders;

use App\Models\Person;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminRole = Role::query()->where('name', 'admin')->firstOrFail();

        $name = env('ADMIN_NAME', 'Administrador da Igreja');
        $email = env('ADMIN_EMAIL', 'admin@igreja.local');
        $password = env('ADMIN_PASSWORD', 'password');

        $user = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'phone' => null,
                'password_hash' => Hash::make($password),
                'role_id' => $adminRole->id,
                'is_active' => true,
                'last_login_at' => null,
            ],
        );

        Person::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'full_name' => $name,
                'preferred_name' => $name,
                'phone' => '00000000000',
                'email' => $email,
                'main_role_id' => $adminRole->id,
                'status' => 'active',
            ],
        );
    }
}
