<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCustomerProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_a_customer_profile_from_the_customer_directory(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create([
            'name' => 'Taylor Guest',
            'phone' => '555-0101',
            'profile_photo_path' => 'profile-photos/1/avatar.jpg',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.customers.index'))
            ->assertOk()
            ->assertSee(route('admin.customers.show', ['customer' => $customer->id]))
            ->assertSee('storage/profile-photos/1/avatar.jpg', false);

        $this->get(route('admin.customers.show', ['customer' => $customer->id]))
            ->assertOk()
            ->assertSee('Taylor Guest')
            ->assertSee($customer->email)
            ->assertSee('555-0101')
            ->assertSee('profile-photos/1/avatar.jpg', false);
    }

    public function test_only_admins_can_view_customer_profiles_and_admin_accounts_are_not_customers(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('admin.customers.show', ['customer' => $customer->id]))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.customers.show', ['customer' => $admin->id]))
            ->assertNotFound();
    }
}
