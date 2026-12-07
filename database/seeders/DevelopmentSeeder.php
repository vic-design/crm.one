<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DevelopmentSeeder extends Seeder
{
    public function run(): void
    {
        $manager = Role::create(['name' => 'manager']);
        $manager->givePermissionTo([
            'view roles', 'view users', 'create users',
            'view tags', 'create tags', 'edit tags', 'delete tags',
            'view activity log',
            'view clients', 'create clients', 'edit clients', 'delete clients',
            'manage contacts',
            'view content', 'create content', 'edit content', 'delete content',
        ]);

        $guest = Role::create(['name' => 'guest']);
        $guest->givePermissionTo([
            'view roles', 'view users', 'view tags',
            'view activity log', 'view clients', 'view content',
        ]);

        $managerUser = User::factory()->create(['name' => 'Manager', 'email' => 'manager@crm.test']);
        $managerUser->assignRole('manager');

        $guestUser = User::factory()->create(['name' => 'Guest', 'email' => 'guest@crm.test']);
        $guestUser->assignRole('guest');
    }
}
