<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_links_to_laravel_catalog_and_account_pages(): void
    {
        $response = $this->get('/');

        $response
            ->assertOk()
            ->assertSee("MITCHELL'S <b>PARK</b>", false)
            ->assertSee('/rooms', false)
            ->assertSee('/cottages', false)
            ->assertSee('/events', false)
            ->assertDontSee('/pool', false)
            ->assertDontSee('Swimming Pool')
            ->assertSee('/book', false)
            ->assertSee('/login', false)
            ->assertSee('/register', false)
            ->assertDontSee('<a href="'.route('booking.start').'">Book now</a>', false)
            ->assertDontSee('<a href="'.route('register').'">Create account</a>', false);
    }

    public function test_catalog_pages_are_served_by_laravel(): void
    {
        $this->get('/rooms')
            ->assertOk()
            ->assertSee('ACCOMMODATIONS')
            ->assertSee('guest-catalog inventory-grid-page', false)
            ->assertDontSee('<a href="'.route('booking.start').'">Book now</a>', false)
            ->assertDontSee('<a href="'.route('register').'">Create account</a>', false);
        $this->get('/cottages')->assertOk()->assertSee('DAY &amp; OVERNIGHT', false);
        $this->get('/events')->assertOk()->assertSee('Event Venues');
    }

    public function test_customer_catalog_uses_the_inventory_grid_layout(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/rooms')
            ->assertOk()
            ->assertSee('customer-page inventory-grid-page', false)
            ->assertSee('room-container', false);
    }

    public function test_pool_page_is_removed_and_booking_page_remains_available(): void
    {
        $this->get('/pool')->assertNotFound();
        $this->get('/book')->assertOk()->assertSee('Online booking');
    }

    public function test_authenticated_customer_pages_use_the_sidebar_interface(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('GUEST MENU')
            ->assertSee('customer-sidebar', false)
            ->assertSee('My Room Bookings')
            ->assertSee('My Cottage Bookings')
            ->assertSee('My Event Bookings')
            ->assertDontSee('Swimming Pool')
            ->assertDontSee('Book Online');
    }

    public function test_inventory_detail_page_shows_item_information(): void
    {
        $roomId = $this->createRoom();

        $this->get(route('inventory.show', ['category' => 'rooms', 'item' => $roomId]))
            ->assertOk()
            ->assertSee('Garden Room')
            ->assertSee('Log in to book')
            ->assertSee(asset('uploads/garden-room.jpg'), false)
            ->assertSee(route('login'), false);
    }

    public function test_auth_pages_include_the_theme_toggle(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('data-theme-toggle', false)
            ->assertSee(asset('css/theme-mode.css'), false)
            ->assertSee('mpark-theme', false);
        $this->get('/register')->assertOk()->assertSee('data-theme-toggle', false);
    }

    public function test_customer_can_register_with_sqlite(): void
    {
        $response = $this->post('/register', [
            'name' => 'Guest User',
            'email' => 'guest@example.com',
            'phone' => '555-0100',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'role' => 'admin',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('users', [
            'email' => 'guest@example.com',
            'phone' => '555-0100',
            'role' => 'customer',
        ]);
        $this->assertAuthenticated();
    }

    public function test_successful_login_opens_the_customer_dashboard(): void
    {
        $user = User::factory()->create([
            'email' => 'returning@example.com',
            'password' => Hash::make('secret-password'),
        ]);

        $this->withSession(['url.intended' => route('home')])
            ->post('/login', [
                'email' => 'returning@example.com',
                'password' => 'secret-password',
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('aria-label="Customer dashboard"', false)
            ->assertDontSee('Administrator account header')
            ->assertDontSee('<strong>Administration</strong>', false)
            ->assertDontSee('Welcome back, '.$user->name);
    }

    public function test_admin_login_opens_the_protected_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => Hash::make('secret-password'),
            'role' => 'admin',
        ]);

        $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'secret-password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Bookings')
            ->assertSee('Rooms')
            ->assertSee('Cottages')
            ->assertSee('Events')
            ->assertSee('New Listing')
            ->assertSee('Refunds')
            ->assertSee('Chat')
            ->assertDontSee('Reservation Deposit')
            ->assertSee(route('admin.inventory.index', ['category' => 'rooms']), false)
            ->assertSee(route('admin.inventory.create', ['category' => 'rooms']), false)
            ->assertSee('aria-label="Admin dashboard"', false)
            ->assertSee('<strong>Administration</strong>', false)
            ->assertSee('data-theme-toggle', false)
            ->assertDontSee('View customer site')
            ->assertDontSee('Welcome back, '.$admin->name)
            ->assertDontSee('Review booking requests');
        $this->get(route('admin.bookings.index'))
            ->assertOk()
            ->assertSee('Booking Management')
            ->assertSee('All Bookings');
        $this->get('/dashboard')->assertRedirect(route('admin.dashboard'));
    }

    public function test_customer_cannot_open_the_admin_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertForbidden();
        $this->get(route('admin.bookings.index'))->assertForbidden();
        $this->patch(route('admin.bookings.status', ['booking' => 1]), [
            'status' => 'approved',
        ])->assertForbidden();
    }

    public function test_admin_can_filter_and_review_booking_requests(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['name' => 'Resort Guest']);
        $roomId = $this->createRoom();
        $cottageId = DB::table('cottages')->insertGetId([
            'cottage_name' => 'Quiet Cottage',
            'description' => 'A peaceful retreat.',
            'capacity' => 4,
            'price' => 200,
            'status' => 'available',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $bookingAttributes = [
            'user_id' => $customer->id,
            'guests' => 2,
            'total_price' => 250,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ];
        $roomBookingId = DB::table('bookings')->insertGetId(array_merge($bookingAttributes, [
            'room_id' => $roomId,
            'check_in' => now()->addDays(3)->toDateString(),
            'check_out' => now()->addDays(5)->toDateString(),
        ]));
        $cottageBookingId = DB::table('bookings')->insertGetId(array_merge($bookingAttributes, [
            'cottage_id' => $cottageId,
            'check_in' => now()->addDays(7)->toDateString(),
            'check_out' => now()->addDays(9)->toDateString(),
        ]));

        $this->actingAs($admin)
            ->get(route('admin.bookings.index', ['category' => 'rooms']))
            ->assertOk()
            ->assertSee('requests')
            ->assertSee('Garden Room')
            ->assertSee('Resort Guest')
            ->assertDontSee('Quiet Cottage')
            ->assertSee('name="status" value="approved"', false)
            ->assertSee('name="status" value="rejected"', false)
            ->assertSee('disabled', false)
            ->assertSee('Full payment required before approval')
            ->assertSee('Event Bookings');

        $this->from(route('admin.bookings.index', ['category' => 'rooms']))
            ->patch(route('admin.bookings.status', ['booking' => $roomBookingId, 'category' => 'rooms']), [
            'status' => 'approved',
            ])
            ->assertRedirect(route('admin.bookings.index', ['category' => 'rooms']))
            ->assertSessionHasErrors('status');
        $this->assertDatabaseHas('bookings', [
            'id' => $roomBookingId,
            'status' => 'pending',
        ]);

        $this->from(route('admin.bookings.index', ['category' => 'rooms']))
            ->patch(route('admin.bookings.status', ['booking' => $roomBookingId, 'category' => 'rooms']), [
                'status' => 'approved',
            ])
            ->assertRedirect(route('admin.bookings.index', ['category' => 'rooms']))
            ->assertSessionHasErrors('status');

        $proofPath = $this->paymentProofUpload()->store('payment-proofs', 'local');
        DB::table('bookings')->where('id', $roomBookingId)->update([
            'payment_status' => 'pending_verification',
            'payment_reference' => 'REF-ROOM-001',
            'payment_proof_path' => $proofPath,
        ]);
        $this->get(route('admin.bookings.index', ['category' => 'rooms']))
            ->assertOk()
            ->assertSee('name="status" value="approved"', false)
            ->assertDontSee('Full payment required before approval')
            ->assertSee('View payment screenshot');
        $this->get(route('admin.bookings.payment-proof', ['booking' => $roomBookingId]))->assertOk();
        $this->patch(route('admin.bookings.status', ['booking' => $roomBookingId, 'category' => 'rooms']), [
            'status' => 'approved',
        ])->assertRedirect(route('admin.bookings.index', ['category' => 'rooms']));
        $this->assertDatabaseHas('bookings', [
            'id' => $roomBookingId,
            'status' => 'approved',
            'payment_status' => 'paid',
        ]);
        $this->assertDatabaseHas('payments', [
            'booking_id' => $roomBookingId,
            'amount' => 250,
            'reference_code' => 'REF-ROOM-001',
        ]);
        $this->from(route('admin.bookings.index', ['category' => 'rooms']))
            ->patch(route('admin.bookings.status', ['booking' => $roomBookingId, 'category' => 'rooms']), [
                'status' => 'rejected',
            ])
            ->assertRedirect(route('admin.bookings.index', ['category' => 'rooms']))
            ->assertSessionHasErrors('status');
        $this->assertDatabaseHas('bookings', [
            'id' => $roomBookingId,
            'status' => 'approved',
        ]);

        $this->patch(route('admin.bookings.status', ['booking' => $cottageBookingId, 'category' => 'cottages']), [
            'status' => 'rejected',
        ])->assertRedirect(route('admin.bookings.index', ['category' => 'cottages']));
        $this->assertDatabaseHas('bookings', [
            'id' => $cottageBookingId,
            'status' => 'rejected',
        ]);

        $this->actingAs($customer)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('Approved')
            ->assertSee('Rejected');
    }

    public function test_customer_cannot_view_another_booking_payment_proof(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $roomId = $this->createRoom();
        $bookingId = $this->createBooking($otherCustomer, $roomId, 250);
        $proofPath = $this->paymentProofUpload()->store('payment-proofs', 'local');

        DB::table('bookings')->where('id', $bookingId)->update([
            'payment_status' => 'pending_verification',
            'payment_reference' => 'REF-PRIVATE',
            'payment_proof_path' => $proofPath,
        ]);

        $this->actingAs($customer)
            ->get(route('admin.bookings.payment-proof', ['booking' => $bookingId]))
            ->assertForbidden();
    }

    public function test_admin_command_promotes_an_existing_account(): void
    {
        $user = User::factory()->create(['email' => 'promoted@example.com']);

        $this->artisan('admin:create', ['email' => $user->email])
            ->expectsOutput('Admin access granted to the existing account promoted@example.com.')
            ->assertExitCode(0);

        $this->assertDatabaseHas('users', [
            'email' => 'promoted@example.com',
            'role' => 'admin',
        ]);
    }

    public function test_admin_command_creates_a_new_account_with_a_hashed_password(): void
    {
        $this->artisan('admin:create', ['email' => 'new-admin@example.com'])
            ->expectsQuestion('Admin name', 'New Admin')
            ->expectsQuestion('Password (minimum 8 characters)', 'secret-password')
            ->expectsQuestion('Confirm password', 'secret-password')
            ->expectsOutput('Admin account new-admin@example.com created in the configured application database.')
            ->assertExitCode(0);

        $admin = User::query()->where('email', 'new-admin@example.com')->firstOrFail();
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue(Hash::check('secret-password', $admin->password));
    }

    public function test_guest_cannot_open_the_customer_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_authenticated_user_visiting_home_is_sent_to_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertRedirect(route('dashboard'));
    }

    public function test_customer_can_book_a_room_and_view_it_in_their_history(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $roomId = $this->createRoom();
        $checkIn = now()->addDays(3)->toDateString();
        $checkOut = now()->addDays(5)->toDateString();

        $this->actingAs($user)
            ->get(route('booking.create', ['category' => 'rooms', 'item' => $roomId]))
            ->assertOk()
            ->assertSee('data-booking-payment-form', false)
            ->assertSee('name="payment_proof"', false)
            ->assertSee('booking-payment-estimate.js');

        $this->actingAs($user)
            ->post(route('booking.store', ['category' => 'rooms', 'item' => $roomId]), [
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'guests' => 2,
                'payment_reference' => 'ROOM-REF-001',
                'payment_proof' => $this->paymentProofUpload(),
            ])
            ->assertRedirect(route('bookings.index'));

        $booking = DB::table('bookings')->first();
        $this->assertSame('pending', $booking->status);
        $this->assertSame(250.0, (float) $booking->total_price);
        $this->assertSame('pending_verification', $booking->payment_status);
        $this->assertSame('ROOM-REF-001', $booking->payment_reference);
        Storage::disk('local')->assertExists($booking->payment_proof_path);

        $this->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('Garden Room')
            ->assertSee('Pending')
            ->assertSee('Awaiting review');
    }

    public function test_customer_can_filter_booking_history_by_category(): void
    {
        $user = User::factory()->create();
        $roomId = $this->createRoom();
        $cottageId = DB::table('cottages')->insertGetId([
            'cottage_name' => 'Quiet Cottage',
            'description' => 'A peaceful retreat.',
            'capacity' => 4,
            'price' => 200,
            'status' => 'available',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $bookingAttributes = [
            'user_id' => $user->id,
            'guests' => 1,
            'total_price' => 200,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ];
        DB::table('bookings')->insert(array_merge($bookingAttributes, ['room_id' => $roomId]));
        DB::table('bookings')->insert(array_merge($bookingAttributes, ['cottage_id' => $cottageId]));

        $this->actingAs($user)
            ->get(route('bookings.index', ['category' => 'rooms']))
            ->assertOk()
            ->assertSee('My Room Bookings')
            ->assertSee('Garden Room')
            ->assertDontSee('Quiet Cottage');
    }

    public function test_customer_can_request_an_event_venue_with_a_time_range(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $eventHallId = DB::table('event_halls')->insertGetId([
            'hall_name' => 'Garden Hall',
            'description' => 'An open event space.',
            'capacity' => 80,
            'price' => 900,
            'status' => 'available',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $eventDate = now()->addDays(10)->toDateString();
        $bookingRoute = ['category' => 'events', 'item' => $eventHallId];

        $this->actingAs($user)
            ->get(route('booking.create', $bookingRoute))
            ->assertOk()
            ->assertSee('What are you celebrating?')
            ->assertSee('name="start_time"', false);

        $this->post(route('booking.store', $bookingRoute), [
            'event_type' => 'Birthday',
            'event_date' => $eventDate,
            'start_time' => '10:00',
            'end_time' => '12:00',
            'guests' => 30,
            'payment_reference' => 'EVENT-REF-001',
            'payment_proof' => $this->paymentProofUpload(),
        ])->assertRedirect(route('bookings.index'));

        $this->assertDatabaseHas('bookings', [
            'event_hall_id' => $eventHallId,
            'event_type' => 'Birthday',
            'event_date' => $eventDate,
            'total_price' => \App\Support\StayDurationCalculator::suggestedHourlyRate(900) * 2,
            'status' => 'pending',
        ]);
    }

    public function test_pending_room_booking_blocks_overlapping_dates(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $roomId = $this->createRoom();
        $checkIn = now()->addDays(3)->toDateString();
        $checkOut = now()->addDays(5)->toDateString();
        $bookingUrl = route('booking.store', ['category' => 'rooms', 'item' => $roomId]);
        $bookingData = [
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'guests' => 2,
            'payment_reference' => 'ROOM-REF-002',
        ];

        $this->actingAs($user)->post($bookingUrl, array_merge($bookingData, [
            'payment_proof' => $this->paymentProofUpload(),
        ]))->assertRedirect(route('bookings.index'));
        $this->from(route('booking.create', ['category' => 'rooms', 'item' => $roomId]))
            ->post($bookingUrl, array_merge($bookingData, [
                'payment_reference' => 'ROOM-REF-003',
                'payment_proof' => $this->paymentProofUpload(),
            ]))
            ->assertSessionHasErrors('check_in');

        $this->assertSame(1, DB::table('bookings')->count());
    }

    public function test_admin_can_manage_inventory_and_customers_cannot(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('admin.inventory.index', ['category' => 'rooms']))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('admin.inventory.store', ['category' => 'rooms']), [
                'room_name' => 'Poolside Room',
                'room_type' => 'Deluxe',
                'description' => 'A room beside the pool.',
                'capacity' => 4,
                'price' => '350.00',
                'status' => 'available',
            ])
            ->assertRedirect(route('admin.inventory.index', ['category' => 'rooms']));

        $roomId = DB::table('rooms')->where('room_name', 'Poolside Room')->value('id');
        $this->assertNotNull($roomId);
        $this->put(route('admin.inventory.update', ['category' => 'rooms', 'item' => $roomId]), [
            'room_name' => 'Poolside Room',
            'room_type' => 'Deluxe',
            'description' => 'Closed for repairs.',
            'capacity' => 4,
            'price' => '350.00',
            'status' => 'maintenance',
        ])->assertRedirect(route('admin.inventory.index', ['category' => 'rooms']));

        $this->assertDatabaseHas('rooms', ['id' => $roomId, 'status' => 'maintenance']);
        $this->get(route('admin.customers.index', ['q' => $customer->name]))
            ->assertOk()
            ->assertSee($customer->email);
    }

    public function test_all_admin_workflow_pages_render_for_an_administrator(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.inventory.index', ['category' => 'rooms']))
            ->assertOk()
            ->assertSee('CATALOG MANAGEMENT');
        $this->get(route('admin.inventory.create', ['category' => 'rooms']))
            ->assertOk()
            ->assertSee('Room type');
        $this->get(route('admin.customers.index'))->assertOk()->assertSee($customer->email);
        $this->get('/admin/payments')->assertNotFound();
        $this->get(route('admin.refunds.index'))->assertOk()->assertSee('Refund requests');
        $this->get('/admin/reservation-settings')->assertNotFound();
        $this->get(route('admin.messages.index'))->assertOk()->assertSee('No conversations yet');
        $this->get(route('admin.messages.show', ['customer' => $customer->id]))
            ->assertOk()
            ->assertSee($customer->email);

    }

    public function test_booking_submission_requires_a_payment_reference_and_screenshot(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create();
        $roomId = $this->createRoom();

        $this->actingAs($customer)
            ->from(route('booking.create', ['category' => 'rooms', 'item' => $roomId]))
            ->post(route('booking.store', ['category' => 'rooms', 'item' => $roomId]), [
                'check_in' => now()->addDays(3)->toDateString(),
                'check_out' => now()->addDays(5)->toDateString(),
                'guests' => 2,
            ])
            ->assertRedirect(route('booking.create', ['category' => 'rooms', 'item' => $roomId]))
            ->assertSessionHasErrors(['payment_reference', 'payment_proof']);

        $this->assertSame(0, DB::table('bookings')->count());
    }

    public function test_reservation_deposit_storage_is_removed(): void
    {
        $this->assertFalse(Schema::hasColumn('bookings', 'reservation_fee'));
        $this->assertFalse(Schema::hasTable('resort_settings'));
    }

    public function test_customer_can_request_refund_and_admin_can_approve_manual_refund(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create();
        $roomId = $this->createRoom();
        $bookingId = $this->createBooking($customer, $roomId, 250);

        DB::table('payments')->insert([
            'booking_id' => $bookingId,
            'user_id' => $customer->id,
            'recorded_by' => $admin->id,
            'amount' => '250.00',
            'payment_method' => 'Payment proof',
            'reference_code' => 'PAID-REF-001',
            'status' => 'paid',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($customer)
            ->post(route('bookings.refund-request', ['booking' => $bookingId]), [
                'reason' => 'My plans have changed.',
            ])
            ->assertRedirect(route('bookings.index'));
        $refundId = DB::table('refund_requests')->where('booking_id', $bookingId)->value('id');
        $this->assertDatabaseHas('bookings', [
            'id' => $bookingId,
            'cancellation_status' => 'pending',
        ]);

        $reviewUrl = route('admin.refunds.update', ['refund' => $refundId]);
        $this->actingAs($admin)
            ->from(route('admin.refunds.index'))
            ->patch($reviewUrl, [
                'status' => 'approved',
                'approved_amount' => '250.00',
                'inconvenience_fee' => '1.00',
            ])
            ->assertRedirect(route('admin.refunds.index'))
            ->assertSessionHasErrors('approved_amount');
        $this->assertDatabaseHas('refund_requests', ['id' => $refundId, 'status' => 'pending']);

        $this->patch($reviewUrl, [
            'status' => 'approved',
            'approved_amount' => '200.00',
            'inconvenience_fee' => '50.00',
            'admin_note' => 'Manual refund completed.',
        ])->assertRedirect(route('admin.refunds.index'));

        $this->assertDatabaseHas('bookings', [
            'id' => $bookingId,
            'status' => 'cancelled',
            'cancellation_status' => 'approved',
            'payment_status' => 'partially_refunded',
            'refund_amount' => 200,
            'inconvenience_fee' => 50,
        ]);
        $this->assertDatabaseHas('refund_requests', [
            'id' => $refundId,
            'status' => 'approved',
            'approved_amount' => 200,
        ]);
    }

    public function test_customer_can_request_refund_after_a_rejected_booking_with_payment_proof(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create();
        $roomId = $this->createRoom();
        $bookingId = $this->createBooking($customer, $roomId, 250);
        $proofPath = $this->paymentProofUpload()->store('payment-proofs', 'local');
        DB::table('bookings')->where('id', $bookingId)->update([
            'status' => 'rejected',
            'payment_status' => 'pending_verification',
            'payment_reference' => 'REJECTED-REF-001',
            'payment_proof_path' => $proofPath,
        ]);

        $this->actingAs($customer)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('Request cancellation/refund');
        $this->post(route('bookings.refund-request', ['booking' => $bookingId]), [
            'reason' => 'The booking was rejected.',
        ])->assertRedirect(route('bookings.index'));

        $this->assertDatabaseHas('refund_requests', [
            'booking_id' => $bookingId,
            'requested_amount' => 250,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.refunds.index'))
            ->assertOk()
            ->assertSee('REJECTED-REF-001')
            ->assertSee(route('admin.bookings.payment-proof', ['booking' => $bookingId]), false);
    }

    public function test_customer_and_admin_can_use_private_stored_message_threads(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create();
        $otherCustomer = User::factory()->create();

        $this->actingAs($customer)
            ->post(route('messages.store'), ['message' => 'Can I ask about my room?'])
            ->assertRedirect(route('messages.index'));
        $messageId = DB::table('chat_messages')->where('customer_id', $customer->id)->value('id');

        $this->actingAs($admin)
            ->get(route('admin.messages.show', ['customer' => $customer->id]))
            ->assertOk()
            ->assertDontSee('data-customer-chat-widget')
            ->assertSee('Can I ask about my room?');
        $this->assertNotNull(DB::table('chat_messages')->where('id', $messageId)->value('read_at'));

        $this->post(route('admin.messages.store', ['customer' => $customer->id]), [
            'message' => 'Yes, please send us your dates.',
        ])->assertRedirect(route('admin.messages.show', ['customer' => $customer->id]));

        $adminReplyId = DB::table('chat_messages')
            ->where('customer_id', $customer->id)
            ->where('sender_role', 'admin')
            ->value('id');
        $this->actingAs($customer)
            ->post(route('messages.read'))
            ->assertNoContent();
        $this->assertNotNull(DB::table('chat_messages')->where('id', $adminReplyId)->value('read_at'));

        $this->actingAs($otherCustomer)
            ->get(route('messages.index'))
            ->assertOk()
            ->assertDontSee('Can I ask about my room?')
            ->assertDontSee('Yes, please send us your dates.');
        $this->actingAs($customer)
            ->get(route('messages.index'))
            ->assertOk()
            ->assertSee('data-customer-chat-widget')
            ->assertSee('Yes, please send us your dates.');

        $this->postJson(route('messages.store'), ['message' => 'Sent from the floating chat'])
            ->assertCreated()
            ->assertJsonPath('message', 'Sent from the floating chat');
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Sent from the floating chat');
    }

    private function createBooking(User $customer, int $roomId, float $total): int
    {
        return DB::table('bookings')->insertGetId([
            'user_id' => $customer->id,
            'room_id' => $roomId,
            'guests' => 2,
            'total_price' => $total,
            'status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function paymentProofUpload(): UploadedFile
    {
        $content = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lqsAAAAASUVORK5CYII=',
            true
        );

        if ($content === false) {
            throw new \RuntimeException('The payment proof test fixture is invalid.');
        }

        return UploadedFile::fake()->createWithContent('payment-proof.png', $content);
    }

    private function createRoom(): int
    {
        return DB::table('rooms')->insertGetId([
            'room_name' => 'Garden Room',
            'room_type' => 'Standard',
            'description' => 'A comfortable garden-side room.',
            'capacity' => 3,
            'price' => 125,
            'image' => 'uploads/garden-room.jpg',
            'status' => 'available',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
