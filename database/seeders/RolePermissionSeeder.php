<?php

namespace Database\Seeders;

use App\Enums\UserType;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Permissions::names() as $name) {
            Permission::findOrCreate($name, 'web');
        }

        foreach (Permissions::defaultRoles() as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($permissions);
        }

        $manager = User::firstOrCreate(
            ['email' => 'manager@brada.test'],
            [
                'name' => 'Store Manager',
                'password' => Hash::make('password'),
                'type' => UserType::Staff->value,
                'status' => 'active',
                'phone' => '+962 7 9000 0000',
                'email_verified_at' => now(),
            ],
        );

        $manager->syncRoles(['Manager']);

        $clerk = User::firstOrCreate(
            ['email' => 'clerk@brada.test'],
            [
                'name' => 'Order Clerk',
                'password' => Hash::make('password'),
                'type' => UserType::Staff->value,
                'status' => 'active',
                'email_verified_at' => now(),
            ],
        );

        $clerk->syncRoles(['Order Clerk']);

        User::firstOrCreate(
            ['email' => 'layla@example.com'],
            [
                'name' => 'Layla Haddad',
                'password' => Hash::make('password'),
                'type' => UserType::Customer->value,
                'status' => 'active',
                'phone' => '+962 79 123 4567',
                'email_verified_at' => now(),
            ],
        );
    }
}
