<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class ResortInventory
{
    private const CATEGORIES = [
        'rooms' => [
            'table' => 'rooms',
            'name_field' => 'room_name',
            'type_field' => 'room_type',
            'label' => 'Rooms',
            'singular' => 'Room',
            'booking_column' => 'room_id',
            'price_unit' => 'night',
        ],
        'cottages' => [
            'table' => 'cottages',
            'name_field' => 'cottage_name',
            'type_field' => null,
            'label' => 'Cottages',
            'singular' => 'Cottage',
            'booking_column' => 'cottage_id',
            'price_unit' => 'night',
        ],
        'events' => [
            'table' => 'event_halls',
            'name_field' => 'hall_name',
            'type_field' => null,
            'label' => 'Event venues',
            'singular' => 'Event venue',
            'booking_column' => 'event_hall_id',
            'price_unit' => 'event',
        ],
    ];

    public static function definition(string $category): array
    {
        abort_unless(isset(self::CATEGORIES[$category]), 404);

        return self::CATEGORIES[$category];
    }

    public static function item(string $category, int $id): object
    {
        $definition = self::definition($category);
        $item = DB::table($definition['table'])->where('id', $id)->first();

        abort_if($item === null, 404);

        return $item;
    }

    public static function categories(): array
    {
        return self::CATEGORIES;
    }
}
