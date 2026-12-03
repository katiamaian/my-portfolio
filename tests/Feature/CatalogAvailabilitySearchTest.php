<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CatalogAvailabilitySearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_catalog_categories_show_their_availability_fields(): void
    {
        $this->get(route('rooms'))
            ->assertOk()
            ->assertSee('Check-in')
            ->assertSee('Check-out')
            ->assertSee('Check availability');

        $this->get(route('cottages'))
            ->assertOk()
            ->assertSee('Check-in')
            ->assertSee('Check-out')
            ->assertSee('Check availability');

        $this->get(route('events'))
            ->assertOk()
            ->assertSee('Event date')
            ->assertSee('Start time')
            ->assertSee('End time')
            ->assertSee('Check availability');
    }

    public function test_room_and_cottage_searches_hide_items_with_overlapping_bookings(): void
    {
        $customer = User::factory()->create();
        $checkIn = now()->addDays(10)->toDateString();
        $checkOut = now()->addDays(12)->toDateString();

        $bookedRoom = $this->createItem('rooms', 'room_name', 'Booked Room');
        $this->createItem('rooms', 'room_name', 'Free Room');
        $this->createBooking($customer, 'room_id', $bookedRoom, [
            'check_in' => $checkIn,
            'check_out' => $checkOut,
        ]);

        $this->get(route('rooms', ['check_in' => $checkIn, 'check_out' => $checkOut]))
            ->assertOk()
            ->assertSee('Free Room')
            ->assertDontSee('Booked Room')
            ->assertSee('1 room to discover');

        $bookedCottage = $this->createItem('cottages', 'cottage_name', 'Booked Cottage');
        $this->createItem('cottages', 'cottage_name', 'Free Cottage');
        $this->createBooking($customer, 'cottage_id', $bookedCottage, [
            'check_in' => $checkIn,
            'check_out' => $checkOut,
        ]);

        $this->get(route('cottages', ['check_in' => $checkIn, 'check_out' => $checkOut]))
            ->assertOk()
            ->assertSee('Free Cottage')
            ->assertDontSee('Booked Cottage')
            ->assertSee('1 cottage to discover');
    }

    public function test_event_search_hides_venues_with_overlapping_bookings(): void
    {
        $customer = User::factory()->create();
        $eventHall = $this->createItem('event_halls', 'hall_name', 'Booked Event Hall');
        $this->createItem('event_halls', 'hall_name', 'Free Event Hall');
        $eventDate = now()->addDays(10)->toDateString();

        $this->createBooking($customer, 'event_hall_id', $eventHall, [
            'event_date' => $eventDate,
            'start_time' => '10:00',
            'end_time' => '12:00',
        ]);

        $this->get(route('events', [
            'event_date' => $eventDate,
            'start_time' => '11:00',
            'end_time' => '13:00',
        ]))
            ->assertOk()
            ->assertSee('Free Event Hall')
            ->assertDontSee('Booked Event Hall')
            ->assertSee('1 event venue to discover');
    }

    private function createItem(string $table, string $nameField, string $name): int
    {
        $data = [
            $nameField => $name,
            'description' => 'Availability test item.',
            'capacity' => 10,
            'price' => 100,
            'status' => 'available',
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if ($table === 'rooms') {
            $data['room_type'] = 'Standard';
        }

        return DB::table($table)->insertGetId($data);
    }

    private function createBooking(User $customer, string $itemColumn, int $itemId, array $dates): void
    {
        DB::table('bookings')->insert(array_merge([
            'user_id' => $customer->id,
            'room_id' => null,
            'cottage_id' => null,
            'event_hall_id' => null,
            $itemColumn => $itemId,
            'guests' => 2,
            'total_price' => 100,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ], $dates));
    }
}
