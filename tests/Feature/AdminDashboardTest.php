<?php

namespace Tests\Feature;

use App\Http\Middleware\AddAdminSecurityHeaders;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_before_accessing_the_admin_dashboard(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_all_admin_routes_use_authentication_and_admin_authorization_middleware(): void
    {
        $adminRoutes = 0;

        foreach (app('router')->getRoutes()->getRoutesByName() as $name => $route) {
            if (! str_starts_with($name, 'admin.')) {
                continue;
            }

            $adminRoutes++;
            $middleware = $route->gatherMiddleware();

            $this->assertContains('auth', $middleware, $name);
            $this->assertContains(EnsureUserIsAdmin::class, $middleware, $name);
            $this->assertContains(AddAdminSecurityHeaders::class, $middleware, $name);
        }

        $this->assertGreaterThan(0, $adminRoutes);
    }

    public function test_login_throttles_repeated_attempts(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), [
                'email' => 'admin@example.com',
                'password' => 'incorrect-password',
            ]);
        }

        $this->post(route('login.store'), [
            'email' => 'admin@example.com',
            'password' => 'incorrect-password',
        ])->assertTooManyRequests();
    }

    public function test_admin_login_lands_on_the_dashboard_with_inventory_menus_closed(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $response = $this->get(route('admin.dashboard'))->assertOk();

        $response->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'none'")
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY');

        $this->assertSame(3, substr_count($response->getContent(), 'class="admin-nav-group"'));
        $this->assertStringNotContainsString('class="admin-nav-group" open', $response->getContent());
    }
}
