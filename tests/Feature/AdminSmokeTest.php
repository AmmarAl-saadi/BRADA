<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_admin_screen_renders_for_a_manager(): void
    {
        $this->seed([SettingSeeder::class, RolePermissionSeeder::class, CatalogSeeder::class]);

        $manager = User::create([
            'name' => 'Store Manager',
            'email' => 'smoke.manager@brada.test',
            'password' => 'password',
            'type' => 'staff',
            'status' => 'active',
        ]);
        $manager->assignRole('Manager');

        $screens = [
            '/admin',
            '/admin/products',
            '/admin/products/create',
            '/admin/categories',
            '/admin/brands',
            '/admin/collections',
            '/admin/attributes',
            '/admin/inventory',
            '/admin/inventory/movements',
            '/admin/orders',
            '/admin/customers',
            '/admin/reviews',
            '/admin/coupons',
            '/admin/homepage',
            '/admin/banners',
            '/admin/menus',
            '/admin/pages',
            '/admin/appearance',
            '/admin/settings/general',
            '/admin/settings/currency',
            '/admin/staff',
            '/admin/staff/create',
            '/admin/roles',
            '/admin/activity',
            '/admin/media',
            '/admin/inbox',
            '/admin/subscribers',
        ];

        foreach ($screens as $screen) {
            $this->actingAs($manager)->get($screen)->assertOk();
        }
    }
}
