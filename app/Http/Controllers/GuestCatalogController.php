<?php

namespace App\Http\Controllers;

use App\Support\ResortInventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GuestCatalogController extends Controller
{
    public function rooms(Request $request): View
    {
        return $this->catalog(
            $request,
            'rooms',
            'ACCOMMODATIONS',
            'Rooms',
            'Compare air conditioned and regular rooms, check open dates, and book online.',
            'night'
        );
    }

    public function cottages(Request $request): View
    {
        return $this->catalog(
            $request,
            'cottages',
            'DAY & OVERNIGHT',
            'Cottages',
            'Browse private and family cottages available for your visit.',
            'night'
        );
    }

    public function events(Request $request): View
    {
        return $this->catalog(
            $request,
            'events',
            'GATHERINGS & FUNCTIONS',
            'Event Venues',
            'Reserve a venue with flexible time slots for birthdays, reunions, and celebrations.',
            'event'
        );
    }

    public function show(string $category, int $item): View
    {
        return view('catalog.show', [
            'category' => $category,
            'definition' => ResortInventory::definition($category),
            'item' => ResortInventory::item($category, $item),
        ]);
    }

    private function catalog(
        Request $request,
        string $slug,
        string $eyebrow,
        string $heading,
        string $description,
        string $priceUnit
    ): View {
        $definition = ResortInventory::definition($slug);
        $rules = $slug === 'events'
            ? [
                'event_date' => ['nullable', 'required_with:start_time,end_time', 'date_format:Y-m-d', 'after_or_equal:today'],
                'start_time' => ['nullable', 'required_with:event_date,end_time', 'date_format:H:i'],
                'end_time' => ['nullable', 'required_with:event_date,start_time', 'date_format:H:i', 'after:start_time'],
            ]
            : [
                'check_in' => ['nullable', 'required_with:check_out', 'date_format:Y-m-d', 'after_or_equal:today'],
                'check_out' => ['nullable', 'required_with:check_in', 'date_format:Y-m-d', 'after:check_in'],
            ];
        if ($slug === 'rooms') {
            $rules['room_type'] = ['nullable', Rule::in(['all', 'air_conditioned', 'regular'])];
        }
        $filters = $request->validate($rules);
        $roomTypeFilter = $slug === 'rooms' ? ($filters['room_type'] ?? 'all') : 'all';
        $hasAvailabilitySearch = $slug === 'events'
            ? isset($filters['event_date'], $filters['start_time'], $filters['end_time'])
            : isset($filters['check_in'], $filters['check_out']);

        $itemsQuery = DB::table($definition['table']);

        if ($slug === 'rooms') {
            if ($roomTypeFilter === 'air_conditioned') {
                $itemsQuery->whereRaw('LOWER(room_type) LIKE ?', ['%air%']);
            } elseif ($roomTypeFilter === 'regular') {
                $itemsQuery->whereRaw('LOWER(room_type) LIKE ?', ['%regular%']);
            }
        }

        if ($hasAvailabilitySearch) {
            $itemsQuery
                ->where($definition['table'].'.status', 'available')
                ->whereNotExists(function ($bookings) use ($definition, $slug, $filters): void {
                    $bookings
                        ->selectRaw('1')
                        ->from('bookings')
                        ->whereColumn('bookings.'.$definition['booking_column'], $definition['table'].'.id')
                        ->whereIn('bookings.status', ['pending', 'approved']);

                    if ($slug === 'events') {
                        $bookings
                            ->where('bookings.event_date', $filters['event_date'])
                            ->where('bookings.start_time', '<', $filters['end_time'])
                            ->where('bookings.end_time', '>', $filters['start_time']);

                        return;
                    }

                    $bookings
                        ->where('bookings.check_in', '<', $filters['check_out'])
                        ->where('bookings.check_out', '>', $filters['check_in']);
                });
        }

        return view('catalog.index', [
            'items' => $itemsQuery->orderBy($definition['name_field'])->get(),
            'nameField' => $definition['name_field'],
            'typeField' => $definition['type_field'],
            'category' => $definition['label'],
            'categorySlug' => $slug,
            'priceUnit' => $priceUnit,
            'eyebrow' => $eyebrow,
            'heading' => $heading,
            'description' => $description,
            'availabilityFilters' => $filters,
            'hasAvailabilitySearch' => $hasAvailabilitySearch,
            'roomTypeFilter' => $roomTypeFilter,
        ]);
    }
}
