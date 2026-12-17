<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class ResortInventory
{
    public const MAX_GALLERY_IMAGES = 6;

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

    /**
     * Decode stored per-listing offers/inclusions into a clean list of labels.
     *
     * @return array<int, string>
     */
    public static function parseOffers(?string $raw): array
    {
        if (! \is_string($raw) || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        $items = \is_array($decoded) ? $decoded : preg_split('/\r\n|\r|\n/', $raw);
        if (! \is_array($items)) {
            return [];
        }

        $clean = [];
        foreach ($items as $entry) {
            if (! \is_string($entry)) {
                continue;
            }
            $label = trim($entry);
            if ($label !== '' && ! \in_array($label, $clean, true)) {
                $clean[] = $label;
            }
        }

        return $clean;
    }

    /**
     * Decode stored per-listing gallery image paths into a clean unique list.
     *
     * @return array<int, string>
     */
    public static function parseGalleryImages(?string $raw): array
    {
        if (! \is_string($raw) || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (! \is_array($decoded)) {
            return [];
        }

        $clean = [];
        foreach ($decoded as $entry) {
            if (! \is_string($entry)) {
                continue;
            }
            $path = trim($entry);
            if ($path !== '' && ! \in_array($path, $clean, true)) {
                $clean[] = $path;
            }
        }

        return $clean;
    }

    /**
     * Return all displayable images for a listing, with the primary cover image first.
     *
     * @return array<int, string>
     */
    public static function allImages(object $item): array
    {
        $images = [];

        if (\is_string($item->image ?? null) && trim($item->image) !== '') {
            $images[] = trim($item->image);
        }

        foreach (self::parseGalleryImages($item->gallery_images ?? null) as $path) {
            if (! \in_array($path, $images, true)) {
                $images[] = $path;
            }
        }

        return $images;
    }
}
