<?php

namespace Tests\Feature;

use App\Http\Middleware\AddAdminSecurityHeaders;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

    public function test_admin_dashboard_displays_resort_kpis_schedule_and_pending_queues(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['name' => 'Alex Rivera', 'role' => 'customer']);

        $roomId = DB::table('rooms')->insertGetId([
            'room_name' => 'Ocean Suite',
            'room_type' => 'Suite',
            'capacity' => 4,
            'price' => 3500,
            'status' => 'available',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('rooms')->insert([
            'room_name' => 'Garden Villa',
            'room_type' => 'Villa',
            'capacity' => 6,
            'price' => 5000,
            'status' => 'maintenance',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $approvedBookingId = DB::table('bookings')->insertGetId([
            'user_id' => $customer->id,
            'room_id' => $roomId,
            'check_in' => now()->addDays(2)->toDateString(),
            'check_out' => now()->addDays(4)->toDateString(),
            'guests' => 2,
            'total_price' => 7000,
            'status' => 'approved',
            'payment_status' => 'paid',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('payments')->insert([
            'booking_id' => $approvedBookingId,
            'user_id' => $customer->id,
            'recorded_by' => $admin->id,
            'amount' => 7000,
            'payment_method' => 'Payment proof',
            'status' => 'paid',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('bookings')->insert([
            'user_id' => $customer->id,
            'room_id' => $roomId,
            'check_in' => now()->addDays(6)->toDateString(),
            'check_out' => now()->addDays(7)->toDateString(),
            'guests' => 2,
            'total_price' => 3500,
            'status' => 'pending',
            'payment_status' => 'pending_verification',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();

        $response->assertSee('Admin <em>dashboard</em>', false)
            ->assertSee('Weekly revenue')
            ->assertSee('Monthly revenue')
            ->assertSee('Most booked units')
            ->assertSee('Recent guest inquiries')
            ->assertSee('7,000.00')
            ->assertSee('Ocean Suite')
            ->assertSee('Garden Villa')
            ->assertSee('Alex Rivera');
    }

    public function test_admin_can_manage_landing_promo_video_and_guests_see_watch_video_button(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Watch Video');

        $this->actingAs($admin)
            ->put(route('admin.video.update'), [
                'title' => 'Resort Tour 2026',
                'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            ])
            ->assertRedirect(route('admin.video.edit'));

        auth()->logout();
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Watch Video')
            ->assertSee('https://www.youtube.com/embed/dQw4w9WgXcQ', false);

        $this->actingAs($admin)
            ->put(route('admin.video.update'), [
                'title' => 'Facebook Resort Reel',
                'video_url' => 'https://www.facebook.com/watch/?v=1234567890',
            ])
            ->assertRedirect(route('admin.video.edit'));

        auth()->logout();
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Watch Video')
            ->assertSee('https://www.facebook.com/plugins/video.php?href=', false);
    }

    public function test_customer_can_check_out_anytime_and_admin_can_see_who_checked_out(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create([
            'name' => 'Jamie Cruz',
            'email' => 'jamie@example.com',
            'role' => 'customer',
        ]);

        $roomId = DB::table('rooms')->insertGetId([
            'room_name' => 'Bayview Suite',
            'room_type' => 'Suite',
            'capacity' => 2,
            'price' => 2200,
            'status' => 'available',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $bookingId = DB::table('bookings')->insertGetId([
            'user_id' => $customer->id,
            'room_id' => $roomId,
            'check_in' => now()->addDay()->toDateString(),
            'check_out' => now()->addDays(3)->toDateString(),
            'guests' => 2,
            'total_price' => 4400,
            'status' => 'approved',
            'payment_status' => 'paid',
            'cancellation_status' => 'none',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($customer)
            ->post(route('bookings.check-out', ['booking' => $bookingId]))
            ->assertRedirect();

        $this->assertDatabaseHas('bookings', [
            'id' => $bookingId,
            'status' => 'checked_out',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Who checked out')
            ->assertSee('Jamie Cruz')
            ->assertSee('Bayview Suite');

        $this->actingAs($admin)
            ->get(route('admin.bookings.index', ['status' => 'checked_out']))
            ->assertOk()
            ->assertSee('Jamie Cruz')
            ->assertSee('Checked out');
    }

    public function test_admin_can_view_and_download_sales_report_csv(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create([
            'name' => 'Marco Santos',
            'email' => 'marco@example.com',
            'role' => 'customer',
        ]);

        $roomId = DB::table('rooms')->insertGetId([
            'room_name' => 'Garden Deluxe',
            'room_type' => 'Deluxe',
            'capacity' => 2,
            'price' => 1800,
            'status' => 'available',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $bookingId = DB::table('bookings')->insertGetId([
            'user_id' => $customer->id,
            'room_id' => $roomId,
            'check_in' => now()->toDateString(),
            'check_out' => now()->addDay()->toDateString(),
            'guests' => 2,
            'total_price' => 1800,
            'status' => 'approved',
            'payment_status' => 'paid',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('payments')->insert([
            'booking_id' => $bookingId,
            'user_id' => $customer->id,
            'recorded_by' => $admin->id,
            'amount' => 1800,
            'payment_method' => 'Payment proof',
            'reference_code' => 'REF-1800',
            'status' => 'paid',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.sales.index'))
            ->assertOk()
            ->assertSee('Sales <em>report</em>', false)
            ->assertSee('Marco Santos')
            ->assertSee('Garden Deluxe')
            ->assertSee('1,800.00');

        $csvResponse = $this->actingAs($admin)
            ->get(route('admin.sales.export'))
            ->assertOk();

        $csvResponse->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Marco Santos', $csvResponse->streamedContent());
        $this->assertStringContainsString('REF-1800', $csvResponse->streamedContent());
    }
}
