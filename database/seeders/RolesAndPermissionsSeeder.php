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

        foreach (['Mitglied' => 'Nutzer', 'Vorstand' => 'Verwaltung'] as $old => $new) {
            if (Role::where('name', $old)->exists() && ! Role::where('name', $new)->exists()) {
                Role::where('name', $old)->update(['name' => $new]);
            }
        }

        $permissions = ['access admin', 'manage members', 'manage users', 'manage prices'];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        Role::findOrCreate('Gast', 'web')->syncPermissions([]);
        Role::findOrCreate('Nutzer', 'web')->syncPermissions([]);
        Role::findOrCreate('Verwaltung', 'web')->syncPermissions(['access admin', 'manage members']);
        Role::findOrCreate('Admin', 'web')->syncPermissions($permissions);
    }
}
