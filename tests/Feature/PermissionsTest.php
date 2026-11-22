<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    protected function staff(string $role): User
    {
        $user = User::create([
            'name' => $role.' User',
            'email' => 'staff.'.strtolower(str_replace(' ', '.', $role)).'@brada.test',
            'password' => 'password',
            'type' => 'staff',
            'status' => 'active',
        ]);

        $user->assignRole($role);

        return $user;
    }

    public function test_a_manager_can_open_the_admin_dashboard_and_settings(): void
    {
        $manager = $this->staff('Manager');

        $this->actingAs($manager)->get('/admin')->assertOk();
        $this->actingAs($manager)->get('/admin/settings/general')->assertOk();
    }

    public function test_a_limited_role_is_forbidden_from_pages_outside_its_permissions(): void
    {
        $clerk = $this->staff('Order Clerk');

        $this->actingAs($clerk)->get('/admin/products')->assertForbidden();
        $this->actingAs($clerk)->get('/admin/settings/general')->assertForbidden();
        $this->actingAs($clerk)->get('/admin/orders')->assertOk();
    }

    public function test_a_customer_cannot_enter_the_admin_portal(): void
    {
        $customer = User::create([
            'name' => 'Layla',
            'email' => 'shopper@example.test',
            'password' => 'password',
            'type' => 'customer',
        ]);

        $this->actingAs($customer)->get('/admin')->assertForbidden();
    }

    public function test_guests_are_sent_to_the_admin_sign_in_screen(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/orders')->assertRedirect('/admin/login');
    }

    public function test_the_inventory_clerk_can_see_stock_but_not_settings(): void
    {
        $clerk = $this->staff('Inventory Clerk');

        $this->actingAs($clerk)->get('/admin/inventory')->assertOk();
        $this->actingAs($clerk)->get('/admin/settings/general')->assertForbidden();
    }
}
