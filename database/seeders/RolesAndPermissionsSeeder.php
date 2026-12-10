<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = ['access admin', 'manage members', 'manage users'];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        Role::findOrCreate('Mitglied', 'web');
        Role::findOrCreate('Vorstand', 'web')->syncPermissions(['access admin', 'manage members']);
        Role::findOrCreate('Admin', 'web')->syncPermissions($permissions);
    }
}
