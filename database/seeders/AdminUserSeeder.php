<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (! $email || ! $password) {
            return;
        }

        $this->call(RolesAndPermissionsSeeder::class);

        $user = User::firstOrNew(['email' => $email]);

        if (! $user->exists) {
            $user->name = env('ADMIN_NAME', 'Administrator');
            $user->password = $password;
            $user->email_verified_at = now();
        }

        $user->save();
        $user->assignRole('Admin');
    }
}
