<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        resolve(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'roles'               => ['view', 'create', 'edit', 'delete'],
            'users'               => ['view', 'create', 'edit', 'delete'],
            'tags'                => ['view', 'create', 'edit', 'delete'],
            'activity log'        => ['view', 'delete'],
            'clients'             => ['view', 'create', 'edit', 'delete'],
            'client detail types' => ['manage'],
            'contacts'            => ['manage'],
            'content'             => ['view', 'create', 'edit', 'delete'],
            'todos'               => ['view', 'create', 'edit', 'delete'],
        ];

        foreach ($permissions as $resource => $actions) {
            foreach ($actions as $action) {
                Permission::firstOrCreate(['name' => "{$action} {$resource}"]);
            }
        }

        $admin = Role::firstOrCreate(['name' => 'admin']);
        $admin->syncPermissions(Permission::all());
    }
}
