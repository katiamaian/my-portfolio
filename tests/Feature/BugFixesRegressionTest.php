<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\BookingMonitoring;
use App\Support\ResortChatbot;
use App\Support\SiteVideo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BugFixesRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_deleting_facility_with_expired_or_historical_paid_bookings_is_safely_blocked(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);

        $expiredRoomId = $this->createRoom('Expired Stay Room');
        DB::table('bookings')->insert([
            'user_id' => $customer->id,
            'room_id' => $expiredRoomId,
            'check_in' => '2026-12-18',
            'check_out' => '2026-12-19',
            'guests' => 2,
            'total_price' => 2000,
            'status' => 'expired',
            'payment_status' => 'paid',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.inventory.destroy', ['category' => 'rooms', 'item' => $expiredRoomId]))
            ->assertRedirect(route('admin.inventory.index', ['category' => 'rooms']))
            ->assertSessionHasErrors('delete');

        $this->assertDatabaseHas('rooms', ['id' => $expiredRoomId]);

        $historicalRoomId = $this->createRoom('Historical Paid Room');
        $bookingId = DB::table('bookings')->insertGetId([
            'user_id' => $customer->id,
            'room_id' => $historicalRoomId,
            'check_in' => '2026-12-10',
            'check_out' => '2026-12-11',
            'guests' => 2,
            'total_price' => 2000,
            'status' => 'checked_out',
            'checked_out_at' => now()->subDays(5),
            'payment_status' => 'paid',
            'created_at' => now()->subDays(6),
            'updated_at' => now()->subDays(5),
        ]);

        DB::table('payments')->insert([
            'booking_id' => $bookingId,
            'user_id' => $customer->id,
            'recorded_by' => $admin->id,
            'amount' => 2000,
            'payment_method' => 'Payment proof',
            'reference_code' => 'HIST-001',
            'status' => 'paid',
            'created_at' => now()->subDays(6),
            'updated_at' => now()->subDays(6),
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.inventory.destroy', ['category' => 'rooms', 'item' => $historicalRoomId]))
            ->assertRedirect(route('admin.inventory.index', ['category' => 'rooms']))
            ->assertSessionHasErrors('delete');

        $this->assertDatabaseHas('rooms', ['id' => $historicalRoomId]);

        $unusedRoomId = $this->createRoom('Brand New Room');
        $this->actingAs($admin)
            ->delete(route('admin.inventory.destroy', ['category' => 'rooms', 'item' => $unusedRoomId]))
            ->assertRedirect(route('admin.inventory.index', ['category' => 'rooms']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('rooms', ['id' => $unusedRoomId]);
    }

    public function test_site_video_rejects_spoofed_hosts_and_non_http_schemes(): void
    {
        $this->assertNull(SiteVideo::toEmbedUrl('https://evil-youtube.com/watch?v=dQw4w9WgXcQ'));
        $this->assertNull(SiteVideo::toEmbedUrl('https://notvimeo.com/123456789'));
        $this->assertNull(SiteVideo::toEmbedUrl('javascript://youtube.com/watch?v=dQw4w9WgXcQ'));

        $this->assertSame(
            'https://www.youtube.com/embed/dQw4w9WgXcQ?autoplay=1&rel=0&playsinline=1',
            SiteVideo::toEmbedUrl('https://www.youtube.com/watch?v=dQw4w9WgXcQ')
        );
        $this->assertSame(
            'https://player.vimeo.com/video/123456789?autoplay=1',
            SiteVideo::toEmbedUrl('https://vimeo.com/123456789')
        );
    }

    public function test_registration_is_rate_limited_and_admin_cannot_submit_customer_refund_request(): void
    {
        $route = app('router')->getRoutes()->getByName('register.store');
        $this->assertNotNull($route);
        $this->assertContains('throttle:10,1', $route->gatherMiddleware());

        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $roomId = $this->createRoom('Refund Guard Room');

        $bookingId = DB::table('bookings')->insertGetId([
            'user_id' => $customer->id,
            'room_id' => $roomId,
            'check_in' => '2026-12-22',
            'check_out' => '2026-12-23',
            'guests' => 2,
            'total_price' => 2000,
            'status' => 'pending',
            'payment_status' => 'pending_verification',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post(route('bookings.refund-request', ['booking' => $bookingId]), [
                'reason' => 'Testing admin guard',
            ])
            ->assertNotFound();
    }

    public function test_chatbot_uses_manila_timezone_and_respects_expired_holds_and_checkouts(): void
    {
        // 2026-12-20 17:00 UTC == 2026-12-21 01:00 Asia/Manila
        Carbon::setTestNow(Carbon::create(2026, 12, 20, 17, 0, 0, 'UTC'));

        $customer = User::factory()->create(['role' => 'customer']);
        $blockedRoomId = $this->createRoom('Sunrise Villa');
        $freeRoomId = $this->createRoom('Breeze Suite');

        // Overdue expired booking that hasn't checked out yet (started Dec 20 14:00 Manila, ended Dec 21 14:00? Wait: ended Dec 20 22:00 Manila, overdue at Dec 21 01:00 Manila)
        DB::table('bookings')->insert([
            'user_id' => $customer->id,
            'room_id' => $blockedRoomId,
            'check_in' => '2026-12-21',
            'check_out' => '2026-12-22',
            'scheduled_start_at' => Carbon::create(2026, 12, 21, 14, 0, 0, BookingMonitoring::DISPLAY_TIMEZONE)->utc()->toDateTimeString(),
            'scheduled_end_at' => Carbon::create(2026, 12, 22, 14, 0, 0, BookingMonitoring::DISPLAY_TIMEZONE)->utc()->toDateTimeString(),
            'duration_type' => 'daily',
            'duration_value' => 1,
            'guests' => 2,
            'total_price' => 2000,
            'status' => 'expired',
            'checked_out_at' => null,
            'payment_status' => 'paid',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Already checked-out booking on Dec 21 should NOT block Breeze Suite
        DB::table('bookings')->insert([
            'user_id' => $customer->id,
            'room_id' => $freeRoomId,
            'check_in' => '2026-12-21',
            'check_out' => '2026-12-22',
            'scheduled_start_at' => Carbon::create(2026, 12, 21, 14, 0, 0, BookingMonitoring::DISPLAY_TIMEZONE)->utc()->toDateTimeString(),
            'scheduled_end_at' => Carbon::create(2026, 12, 22, 14, 0, 0, BookingMonitoring::DISPLAY_TIMEZONE)->utc()->toDateTimeString(),
            'duration_type' => 'daily',
            'duration_value' => 1,
            'guests' => 2,
            'total_price' => 2000,
            'status' => 'approved',
            'checked_out_at' => now(),
            'payment_status' => 'paid',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $reply = ResortChatbot::reply('What rooms are available today?');

        // In Manila time, "today" is Dec 21, 2026 (not Dec 20 UTC)
        $this->assertStringContainsString('Dec 21, 2026', $reply);
        $this->assertStringNotContainsString('Sunrise Villa', $reply);
        $this->assertStringContainsString('Breeze Suite', $reply);
    }

    public function test_admin_editing_hourly_booking_preserves_hourly_duration_and_matches_exact_overlap_window(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $roomId = $this->createRoom('Flex Hourly Room', [
            'price' => 3000,
            'daily_rate' => 3000,
            'hourly_rate' => 200,
            'cleaning_buffer_minutes' => 60,
        ]);

        $tz = BookingMonitoring::DISPLAY_TIMEZONE;
        $start = Carbon::create(2026, 12, 24, 10, 0, 0, $tz);
        $end = $start->copy()->addHours(4);

        $hourlyBookingId = DB::table('bookings')->insertGetId([
            'user_id' => $customer->id,
            'room_id' => $roomId,
            'check_in' => '2026-12-24',
            'check_out' => '2026-12-24',
            'start_time' => '10:00:00',
            'end_time' => '14:00:00',
            'duration_type' => 'hourly',
            'duration_value' => 4,
            'use_overnight_rate' => false,
            'cleaning_buffer_minutes' => 60,
            'scheduled_start_at' => $start->copy()->utc()->toDateTimeString(),
            'scheduled_end_at' => $end->copy()->utc()->toDateTimeString(),
            'guests' => 2,
            'total_price' => 800,
            'status' => 'approved',
            'payment_status' => 'paid',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Another evening booking on the same day (16:00 - 20:00 Manila) does NOT overlap 10:00-14:00 + 60m buffer (ends 15:00)
        DB::table('bookings')->insert([
            'user_id' => $customer->id,
            'room_id' => $roomId,
            'check_in' => '2026-12-24',
            'check_out' => '2026-12-24',
            'start_time' => '16:00:00',
            'end_time' => '20:00:00',
            'duration_type' => 'hourly',
            'duration_value' => 4,
            'cleaning_buffer_minutes' => 60,
            'scheduled_start_at' => Carbon::create(2026, 12, 24, 16, 0, 0, $tz)->utc()->toDateTimeString(),
            'scheduled_end_at' => Carbon::create(2026, 12, 24, 20, 0, 0, $tz)->utc()->toDateTimeString(),
            'guests' => 2,
            'total_price' => 800,
            'status' => 'approved',
            'payment_status' => 'paid',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->patchJson(route('admin.bookings.update', ['booking' => $hourlyBookingId]), [
                'facility' => 'rooms:'.$roomId,
                'guests' => 4,
                'check_in' => '2026-12-24',
                'check_out' => '2026-12-24',
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $updated = DB::table('bookings')->where('id', $hourlyBookingId)->first();
        $this->assertSame('hourly', $updated->duration_type);
        $this->assertSame(4, (int) $updated->duration_value);
        $this->assertSame(4, (int) $updated->guests);
        $this->assertEquals(800.00, (float) $updated->total_price);
        $this->assertSame($start->copy()->utc()->toDateTimeString(), $updated->scheduled_start_at);
        $this->assertSame($end->copy()->utc()->toDateTimeString(), $updated->scheduled_end_at);
    }

    public function test_sales_report_uses_manila_date_boundaries_and_allocates_refunds_cleanly_across_multiple_payments(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['name' => 'Elena Cruz', 'role' => 'customer']);
        $roomId = $this->createRoom('Lagoon Suite');

        // 2026-12-20 17:30 UTC == 2026-12-21 01:30 Asia/Manila
        $manilaDec21PaymentUtc = Carbon::create(2026, 12, 20, 17, 30, 0, 'UTC');

        $bookingId = DB::table('bookings')->insertGetId([
            'user_id' => $customer->id,
            'room_id' => $roomId,
            'check_in' => '2026-12-21',
            'check_out' => '2026-12-22',
            'guests' => 2,
            'total_price' => 2500,
            'status' => 'cancelled',
            'payment_status' => 'partially_refunded',
            'created_at' => $manilaDec21PaymentUtc,
            'updated_at' => $manilaDec21PaymentUtc,
        ]);

        // Payment 1: initial booking (2000)
        DB::table('payments')->insert([
            'booking_id' => $bookingId,
            'user_id' => $customer->id,
            'recorded_by' => $admin->id,
            'amount' => 2000,
            'payment_method' => 'Payment proof',
            'reference_code' => 'INIT-2000',
            'status' => 'paid',
            'created_at' => $manilaDec21PaymentUtc,
            'updated_at' => $manilaDec21PaymentUtc,
        ]);

        // Payment 2: stay extension (500)
        DB::table('payments')->insert([
            'booking_id' => $bookingId,
            'user_id' => $customer->id,
            'recorded_by' => $admin->id,
            'amount' => 500,
            'payment_method' => 'Stay extension',
            'reference_code' => 'EXT-500',
            'status' => 'paid',
            'created_at' => $manilaDec21PaymentUtc->copy()->addMinutes(10),
            'updated_at' => $manilaDec21PaymentUtc->copy()->addMinutes(10),
        ]);

        // Single approved refund of 1000 with 200 inconvenience fee for this booking
        DB::table('refund_requests')->insert([
            'booking_id' => $bookingId,
            'user_id' => $customer->id,
            'reviewed_by' => $admin->id,
            'reason' => 'Change of plans',
            'requested_amount' => 2500,
            'approved_amount' => 1000,
            'inconvenience_fee' => 200,
            'status' => 'approved',
            'reviewed_at' => $manilaDec21PaymentUtc->copy()->addMinutes(20),
            'created_at' => $manilaDec21PaymentUtc->copy()->addMinutes(15),
            'updated_at' => $manilaDec21PaymentUtc->copy()->addMinutes(20),
        ]);

        // Should NOT appear on 2026-12-20 in Manila time
        $this->actingAs($admin)
            ->get(route('admin.sales.index', ['from' => '2026-12-20', 'to' => '2026-12-20']))
            ->assertOk()
            ->assertDontSee('INIT-2000')
            ->assertDontSee('EXT-500');

        // SHOULD appear on 2026-12-21 in Manila time, with refund allocated cleanly across rows (500 + 500 = 1000, net 0 + 1500 = 1500)
        $response = $this->actingAs($admin)
            ->get(route('admin.sales.index', ['from' => '2026-12-21', 'to' => '2026-12-21']))
            ->assertOk();

        $records = $response->viewData('records');
        $summary = $response->viewData('summary');

        $this->assertCount(2, $records);
        $this->assertEquals(2500.00, $summary['gross_sales']);
        $this->assertEquals(1000.00, $summary['approved_refunds']);
        $this->assertEquals(200.00, $summary['inconvenience_fees']);
        $this->assertEquals(1500.00, $summary['net_sales']);

        // Sum of individual row values must exactly equal the summary totals (no double-counted refunds!)
        $this->assertEquals($summary['approved_refunds'], round((float) $records->sum('refunded_amount'), 2));
        $this->assertEquals($summary['inconvenience_fees'], round((float) $records->sum('inconvenience_fee'), 2));
        $this->assertEquals($summary['net_sales'], round((float) $records->sum('net_amount'), 2));
    }

    private function createRoom(string $name, array $overrides = []): int
    {
        return (int) DB::table('rooms')->insertGetId(array_merge([
            'room_name' => $name,
            'room_type' => 'Deluxe',
            'capacity' => 6,
            'price' => 2000,
            'daily_rate' => 2000,
            'hourly_rate' => 150,
            'status' => 'available',
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }
}
