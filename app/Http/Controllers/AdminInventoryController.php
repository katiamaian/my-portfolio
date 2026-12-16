<?php

namespace App\Http\Controllers;

use App\Support\ResortInventory;
use App\Support\StayDurationCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminInventoryController extends Controller
{
    public function index(Request $request, string $category): View
    {
        $definition = ResortInventory::definition($category);
        $roomTypeFilter = $category === 'rooms'
            ? (string) $request->query('room_type', 'all')
            : 'all';
        if (! \in_array($roomTypeFilter, ['all', 'air_conditioned', 'regular'], true)) {
            $roomTypeFilter = 'all';
        }

        $query = DB::table($definition['table']);
        if ($category === 'rooms') {
            if ($roomTypeFilter === 'air_conditioned') {
                $query->whereRaw('LOWER(room_type) LIKE ?', ['%air%']);
            } elseif ($roomTypeFilter === 'regular') {
                $query->whereRaw('LOWER(room_type) LIKE ?', ['%regular%']);
            }
        }

        return view('admin.inventory.index', [
            'category' => $category,
            'definition' => $definition,
            'roomTypeFilter' => $roomTypeFilter,
            'items' => $query
                ->orderByDesc('id')
                ->get(),
        ]);
    }

    public function create(string $category): View
    {
        return view('admin.inventory.form', [
            'category' => $category,
            'definition' => ResortInventory::definition($category),
            'item' => null,
        ]);
    }

    public function store(Request $request, string $category): RedirectResponse
    {
        $definition = ResortInventory::definition($category);
        $data = $this->validatedListing($request, $category);
        $now = now();

        DB::table($definition['table'])->insert(array_merge($data, [
            'created_at' => $now,
            'updated_at' => $now,
        ]));

        return redirect()
            ->route('admin.inventory.index', ['category' => $category])
            ->with('status', $definition['singular'].' added to the catalog.');
    }

    public function edit(string $category, int $item): View
    {
        $definition = ResortInventory::definition($category);
        $record = DB::table($definition['table'])->where('id', $item)->first();
        abort_if($record === null, 404);

        return view('admin.inventory.form', [
            'category' => $category,
            'definition' => $definition,
            'item' => $record,
        ]);
    }

    public function update(Request $request, string $category, int $item): RedirectResponse
    {
        $definition = ResortInventory::definition($category);
        $record = DB::table($definition['table'])->where('id', $item)->first();
        abort_if($record === null, 404);

        $data = $this->validatedListing($request, $category, $record);
        $data['updated_at'] = now();

        DB::table($definition['table'])->where('id', $item)->update($data);

        return redirect()
            ->route('admin.inventory.index', ['category' => $category])
            ->with('status', $definition['singular'].' listing updated.');
    }

    public function destroy(string $category, int $item): RedirectResponse
    {
        $definition = ResortInventory::definition($category);
        $record = DB::table($definition['table'])->where('id', $item)->first();
        abort_if($record === null, 404);

        $hasActiveBookings = DB::table('bookings')
            ->where($definition['booking_column'], $item)
            ->whereIn('status', ['pending', 'approved', 'expired'])
            ->exists();

        if ($hasActiveBookings) {
            return redirect()
                ->route('admin.inventory.index', ['category' => $category])
                ->withErrors([
                    'delete' => 'Cannot delete this listing while it has active, pending, or overdue bookings. Set its availability to Maintenance instead.',
                ]);
        }

        $hasHistoricalBookings = DB::table('bookings')
            ->where($definition['booking_column'], $item)
            ->exists();

        if ($hasHistoricalBookings) {
            return redirect()
                ->route('admin.inventory.index', ['category' => $category])
                ->withErrors([
                    'delete' => 'Cannot delete this listing because it has existing booking or payment history. Set its availability to Maintenance instead.',
                ]);
        }

        DB::table($definition['table'])->where('id', $item)->delete();

        if (\is_string($record->image ?? null) && str_starts_with($record->image, 'uploads/')) {
            $fullPath = public_path($record->image);
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }

        return redirect()
            ->route('admin.inventory.index', ['category' => $category])
            ->with('status', $definition['singular'].' deleted from the catalog.');
    }

    private function validatedListing(Request $request, string $category, ?object $current = null): array
    {
        $definition = ResortInventory::definition($category);
        $nameField = $definition['name_field'];
        $rules = [
            $nameField => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:5000'],
            'offers' => ['nullable', 'array', 'max:30'],
            'offers.*' => ['nullable', 'string', 'max:80'],
            'capacity' => ['required', 'integer', 'min:1', 'max:10000'],
            'price' => ['nullable', 'required_without:daily_rate', 'numeric', 'decimal:0,2', 'min:0.01'],
            'daily_rate' => ['nullable', 'required_without:price', 'numeric', 'decimal:0,2', 'min:0.01'],
            'hourly_rate' => ['nullable', 'numeric', 'decimal:0,2', 'min:0.01'],
            'overnight_rate' => ['nullable', 'numeric', 'decimal:0,2', 'min:0.01'],
            'additional_charge' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999'],
            'min_hours' => ['nullable', 'integer', 'min:1', 'max:720'],
            'max_hours' => ['nullable', 'integer', 'min:1', 'max:720', 'gte:min_hours'],
            'min_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'max_days' => ['nullable', 'integer', 'min:1', 'max:365', 'gte:min_days'],
            'cleaning_buffer_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'status' => ['required', Rule::in(['available', 'maintenance'])],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
            'remove_image' => ['sometimes', 'boolean'],
        ];

        if ($category === 'rooms') {
            $rules['room_type'] = ['required', 'string', 'max:50'];
        }

        $validated = $request->validate($rules);
        $offers = [];
        foreach ($validated['offers'] ?? [] as $rawOffer) {
            $label = trim((string) $rawOffer);
            if ($label !== '' && ! \in_array($label, $offers, true)) {
                $offers[] = $label;
            }
        }

        $dailyRate = isset($validated['daily_rate']) && $validated['daily_rate'] !== ''
            ? round((float) $validated['daily_rate'], 2)
            : round((float) $validated['price'], 2);

        $hourlyRate = isset($validated['hourly_rate']) && $validated['hourly_rate'] !== ''
            ? round((float) $validated['hourly_rate'], 2)
            : StayDurationCalculator::suggestedHourlyRate($dailyRate);

        if ($hourlyRate > $dailyRate) {
            throw ValidationException::withMessages([
                'hourly_rate' => 'Hourly rate (₱'.number_format($hourlyRate, 2).') cannot exceed the Daily rate (₱'.number_format($dailyRate, 2).').',
            ]);
        }

        $overnightRate = isset($validated['overnight_rate']) && $validated['overnight_rate'] !== ''
            ? round((float) $validated['overnight_rate'], 2)
            : null;

        $minHours = (int) ($validated['min_hours'] ?? ($current->min_hours ?? 1));
        $maxHours = max($minHours, (int) ($validated['max_hours'] ?? ($current->max_hours ?? 72)));
        $minDays = (int) ($validated['min_days'] ?? ($current->min_days ?? 1));
        $maxDays = max($minDays, (int) ($validated['max_days'] ?? ($current->max_days ?? 60)));

        $data = [
            $nameField => trim($validated[$nameField]),
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
            'offers' => $offers !== [] ? json_encode($offers, JSON_UNESCAPED_UNICODE) : null,
            'capacity' => $validated['capacity'],
            'price' => $dailyRate,
            'daily_rate' => $dailyRate,
            'hourly_rate' => $hourlyRate,
            'overnight_rate' => $overnightRate,
            'additional_charge' => round((float) ($validated['additional_charge'] ?? 0), 2),
            'min_hours' => $minHours,
            'max_hours' => $maxHours,
            'min_days' => $minDays,
            'max_days' => $maxDays,
            'cleaning_buffer_minutes' => (int) ($validated['cleaning_buffer_minutes'] ?? 0),
            'status' => $validated['status'],
            'image' => $current->image ?? null,
        ];

        if ($category === 'rooms') {
            $data['room_type'] = trim($validated['room_type']);
        }

        if ($request->boolean('remove_image')) {
            $data['image'] = null;
        }

        if ($request->hasFile('image')) {
            $directory = public_path('uploads');
            if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
                throw new \RuntimeException('The upload directory could not be created.');
            }

            $file = $request->file('image');
            $filename = $file->hashName();
            $file->move($directory, $filename);
            $data['image'] = 'uploads/'.$filename;
        }

        return $data;
    }
}
