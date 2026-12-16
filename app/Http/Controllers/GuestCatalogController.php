<?php

namespace App\Http\Controllers;

use App\Support\BookingMonitoring;
use App\Support\ResortInventory;
use App\Support\StayDurationCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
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
        $todayManila = Carbon::now(BookingMonitoring::DISPLAY_TIMEZONE)->toDateString();

        $rules = [
            'check_in' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.$todayManila],
            'check_out' => ['nullable', 'required_with:check_in', 'date_format:Y-m-d', 'after:check_in'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'duration_type' => ['nullable', Rule::in(['hourly', 'daily'])],
            'duration_value' => ['nullable', 'integer', 'min:1', 'max:720'],
            'event_date' => ['nullable', 'required_with:start_time,end_time', 'date_format:Y-m-d', 'after_or_equal:'.$todayManila],
            'end_time' => ['nullable', 'date_format:H:i'],
        ];
        if ($slug === 'rooms') {
            $rules['room_type'] = ['nullable', Rule::in(['all', 'air_conditioned', 'regular'])];
        }
        $filters = $request->validate($rules);
        $roomTypeFilter = $slug === 'rooms' ? ($filters['room_type'] ?? 'all') : 'all';

        $isFlexibleSearch = isset($filters['check_in'], $filters['duration_type'], $filters['duration_value']);
        $hasAvailabilitySearch = $isFlexibleSearch || ($slug === 'events'
            ? isset($filters['event_date'], $filters['start_time'], $filters['end_time'])
            : isset($filters['check_in'], $filters['check_out']));

        $itemsQuery = DB::table($definition['table']);

        if ($slug === 'rooms') {
            if ($roomTypeFilter === 'air_conditioned') {
                $itemsQuery->whereRaw('LOWER(room_type) LIKE ?', ['%air%']);
            } elseif ($roomTypeFilter === 'regular') {
                $itemsQuery->whereRaw('LOWER(room_type) LIKE ?', ['%regular%']);
            }
        }

        if ($hasAvailabilitySearch) {
            $itemsQuery->where($definition['table'].'.status', 'available');
        }

        $items = $itemsQuery->orderBy($definition['name_field'])->get();

        if ($hasAvailabilitySearch) {
            $tz = BookingMonitoring::DISPLAY_TIMEZONE;
            $items = $items->filter(function (object $item) use ($slug, $filters, $isFlexibleSearch, $tz): bool {
                $rules = StayDurationCalculator::pricingRules($item);
                if ($isFlexibleSearch) {
                    try {
                        $calc = StayDurationCalculator::calculateStay(
                            $item,
                            (string) $filters['duration_type'],
                            (int) $filters['duration_value'],
                            (string) $filters['check_in'],
                            (string) ($filters['start_time'] ?? ($slug === 'events' ? '09:00' : '14:00'))
                        );
                    } catch (\Throwable) {
                        return false;
                    }

                    return StayDurationCalculator::findOverlap(
                        $slug,
                        (int) $item->id,
                        $calc['starts_at'],
                        $calc['ends_at'],
                        $rules['cleaning_buffer_minutes']
                    ) === null;
                }

                if ($slug === 'events') {
                    $s = Carbon::parse($filters['event_date'].' '.$filters['start_time'], $tz);
                    $e = Carbon::parse($filters['event_date'].' '.$filters['end_time'], $tz);
                    if ($e->lte($s)) {
                        $e->addDay();
                    }
                } else {
                    $s = Carbon::parse($filters['check_in'].' 00:00:00', $tz);
                    $e = Carbon::parse($filters['check_out'].' 12:00:00', $tz);
                }

                return StayDurationCalculator::findOverlap(
                    $slug,
                    (int) $item->id,
                    $s,
                    $e,
                    $rules['cleaning_buffer_minutes']
                ) === null;
            })->values();
        }

        return view('catalog.index', [
            'items' => $items,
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
