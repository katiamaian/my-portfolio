<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

final class ResortChatbot
{
    private const TAGALOG_MARKERS = [
        'magkano', 'pwede', 'puwede', 'meron', 'mayroon', 'saan', 'paano', 'pano',
        'ilan', 'kelan', 'kailan', 'anong', 'ano', 'bukas', 'ngayon', 'ngayong',
        'kayo', 'kami', 'ako', 'namin', 'natin', 'po', 'opo', 'ba', 'naman',
        'kasi', 'lang', 'ito', 'iyan', 'yan', 'yung', 'ung', 'salamat', 'kumusta',
        'kamusta', 'kuwarto', 'kwarto', 'tulugan', 'kubo', 'bayad', 'magbayad',
        'resibo', 'kansela', 'makansela', 'libre', 'bakante', 'oras', 'tao',
        'bisita', 'gabi', 'magpareserve', 'magbook', 'mag-book', 'tuloy',
        'tulong', 'magandang', 'oo', 'hindi', 'wala', 'para sa', 'paki',
        'available ba', 'approved na', 'check ko', 'tignan', 'tingnan',
    ];

    public static function reply(string $question, ?User $user = null): string
    {
        $clean = trim($question);
        $lower = mb_strtolower($clean, 'UTF-8');
        $tl = self::isTagalog($lower);

        $inventory = self::loadInventory();
        $dateRange = self::extractDateRange($lower);
        $guestCount = self::extractGuestCount($lower);

        if ($clean === '') {
            return self::greetingReply($tl);
        }

        if (self::matchesAny($lower, ['salamat', 'thank you', 'thanks', 'ty', 'maraming salamat'])) {
            return $tl
                ? "Walang anuman po! Andito lang ako 24/7 kung may tanong pa kayo tungkol sa rooms, cottages, rates, availability, o booking ninyo sa Mitchell's Park."
                : "You're welcome! I'm here 24/7 whenever you have questions about rooms, cottages, rates, availability, or your bookings at Mitchell's Park.";
        }

        $unitMatch = self::findMentionedUnit($lower, $inventory);
        if ($unitMatch !== null && ! self::matchesAny($lower, ['booking ko', 'my booking', 'status ng', 'refund'])) {
            return self::unitReply($unitMatch, $dateRange, $tl);
        }

        if (self::isBookingStatusIntent($lower)) {
            return self::customerBookingStatusReply($user, $tl);
        }

        if (self::matchesAny($lower, ['cancel', 'refund', 'kansela', 'ibalik', 'bawi'])) {
            return self::cancellationRefundReply($user, $tl);
        }

        if (self::matchesAny($lower, ['check out', 'check-out', 'checkout', 'check in', 'check-in', 'checkin', 'oras', 'time'])) {
            return self::checkInOutReply($tl);
        }

        if (self::matchesAny($lower, ['payment', 'pay', 'bayad', 'magbayad', 'gcash', 'bank', 'receipt', 'resibo', 'screenshot', 'reference', 'downpayment', 'down payment', 'deposit'])) {
            return self::paymentReply($tl);
        }

        if (self::matchesAny($lower, ['how to book', 'paano mag', 'pano mag', 'magbook', 'mag-book', 'magpareserve', 'reserve', 'booking process', 'pareserve', 'step', 'steps'])) {
            return self::howToBookReply($tl);
        }

        if ($dateRange !== null || self::matchesAny($lower, ['available', 'availability', 'bakante', 'vacant', 'libre', 'open ba', 'open kayo'])) {
            return self::availabilityReply($inventory, $dateRange, $guestCount, $lower, $tl);
        }

        if ($guestCount !== null && self::matchesAny($lower, ['tao', 'guest', 'guests', 'kasya', 'pax', 'capacity'])) {
            return self::capacityRecommendationReply($inventory, $guestCount, $tl);
        }

        $hasAircon = self::matchesAny($lower, ['aircon', 'air con', 'air condition', 'air conditioned', 'air-conditioned', 'aircon room', 'may aircon']);
        $hasRegular = self::matchesAny($lower, ['regular room', 'regular rooms', 'regular', 'non-aircon', 'non aircon', 'walang aircon', 'fan room']);
        $hasRoom = self::matchesAny($lower, ['room', 'rooms', 'kuwarto', 'kwarto', 'tulugan', 'overnight']) || $hasAircon || $hasRegular;
        $hasCottage = self::matchesAny($lower, ['cottage', 'cottages', 'kubo', 'tambayan', 'day tour']);
        $hasEvent = self::matchesAny($lower, ['event', 'events', 'hall', 'venue', 'venues', 'kasal', 'wedding', 'birthday', 'party', 'reunion', 'okasyon']);

        if (($hasRoom && $hasCottage) || ($hasRoom && $hasEvent) || ($hasCottage && $hasEvent)) {
            return self::allRatesReply($inventory, $tl);
        }

        if ($hasEvent) {
            return self::categoryReply($inventory, 'events', $tl);
        }

        if ($hasCottage) {
            return self::categoryReply($inventory, 'cottages', $tl);
        }

        if ($hasRoom) {
            if ($hasAircon && ! $hasRegular) {
                return self::categoryReply($inventory, 'rooms', $tl, 'air_conditioned');
            }
            if ($hasRegular && ! $hasAircon) {
                return self::categoryReply($inventory, 'rooms', $tl, 'regular');
            }

            return self::categoryReply($inventory, 'rooms', $tl);
        }

        if (self::matchesAny($lower, ['price', 'prices', 'presyo', 'magkano', 'rate', 'rates', 'fee', 'cost', 'mag-kano'])) {
            return self::allRatesReply($inventory, $tl);
        }

        if (self::matchesAny($lower, ['video', 'watch', 'tour', 'preview'])) {
            return self::videoReply($tl);
        }

        if (self::matchesAny($lower, ['saan', 'location', 'address', 'directions', 'contact', 'admin', 'staff', 'tao', 'agent', 'human', 'support'])) {
            return self::supportReply($user, $tl);
        }

        if (self::isGreetingOnly($lower) || self::matchesAny($lower, ['help', 'tulong', 'menu', 'sino ka', 'who are you', 'ano pwede'])) {
            return self::greetingReply($tl);
        }

        $aiReply = self::tryGeminiReply($clean, $inventory, $user, $tl);
        if ($aiReply !== null) {
            return $aiReply;
        }

        return self::fallbackReply($user, $tl);
    }

    private static function isTagalog(string $lower): bool
    {
        foreach (self::TAGALOG_MARKERS as $marker) {
            if (preg_match('/(?<![\p{L}\p{N}])'.preg_quote($marker, '/').'(?![\p{L}\p{N}])/u', $lower) === 1) {
                return true;
            }
        }

        return false;
    }

    private static function matchesAny(string $text, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (str_contains($needle, ' ') || str_contains($needle, '-')) {
                if (str_contains($text, $needle)) {
                    return true;
                }
            } elseif (preg_match('/(?<![\p{L}\p{N}])'.preg_quote($needle, '/').'(?![\p{L}\p{N}])/u', $text) === 1) {
                return true;
            }
        }

        return false;
    }

    private static function isGreetingOnly(string $lower): bool
    {
        return self::matchesAny($lower, [
            'hi', 'hello', 'hey', 'kumusta', 'kamusta', 'good morning', 'good afternoon',
            'good evening', 'magandang umaga', 'magandang hapon', 'magandang gabi', 'magandang araw', 'yo',
        ]);
    }

    private static function isBookingStatusIntent(string $lower): bool
    {
        return self::matchesAny($lower, [
            'booking ko', 'my booking', 'my bookings', 'reservation ko', 'my reservation',
            'status ng booking', 'booking status', 'approved na', 'approve na', 'pending ba',
            'confirmed na', 'check my booking', 'bayad ko',
        ]);
    }

    /**
     * @return array{rooms: Collection, cottages: Collection, events: Collection}
     */
    private static function loadInventory(): array
    {
        $rooms = DB::table('rooms')
            ->select('id', 'room_name as name', 'room_type as type', 'capacity', 'price', 'status', 'description', 'offers')
            ->orderBy('price')
            ->orderBy('room_name')
            ->get()
            ->map(function ($item) {
                $item->category = 'rooms';
                $item->unit_label = 'night';

                return $item;
            });

        $cottages = DB::table('cottages')
            ->select('id', 'cottage_name as name', 'capacity', 'price', 'status', 'description', 'offers')
            ->orderBy('price')
            ->orderBy('cottage_name')
            ->get()
            ->map(function ($item) {
                $item->category = 'cottages';
                $item->type = 'Cottage';
                $item->unit_label = 'night';

                return $item;
            });

        $events = DB::table('event_halls')
            ->select('id', 'hall_name as name', 'capacity', 'price', 'status', 'description', 'offers')
            ->orderBy('price')
            ->orderBy('hall_name')
            ->get()
            ->map(function ($item) {
                $item->category = 'events';
                $item->type = 'Event Venue';
                $item->unit_label = 'event';

                return $item;
            });

        return [
            'rooms' => $rooms,
            'cottages' => $cottages,
            'events' => $events,
        ];
    }

    private static function findMentionedUnit(string $lower, array $inventory): ?object
    {
        $all = $inventory['rooms']
            ->concat($inventory['cottages'])
            ->concat($inventory['events']);

        foreach ($all as $item) {
            $name = mb_strtolower(trim((string) $item->name), 'UTF-8');
            if ($name !== '' && mb_strlen($name, 'UTF-8') >= 3 && str_contains($lower, $name)) {
                return $item;
            }
        }

        return null;
    }

    /**
     * @return array{start: string, end: string, label: string}|null
     */
    private static function extractDateRange(string $lower): ?array
    {
        $tz = BookingMonitoring::DISPLAY_TIMEZONE;

        if (self::matchesAny($lower, ['today', 'ngayon', 'ngayong gabi', 'tonight'])) {
            $d = Carbon::today($tz);

            return [
                'start' => $d->toDateString(),
                'end' => $d->copy()->addDay()->toDateString(),
                'label' => $d->format('M j, Y'),
            ];
        }

        if (self::matchesAny($lower, ['tomorrow', 'bukas'])) {
            $d = Carbon::tomorrow($tz);

            return [
                'start' => $d->toDateString(),
                'end' => $d->copy()->addDay()->toDateString(),
                'label' => $d->format('M j, Y'),
            ];
        }

        if (preg_match('/\b(\d{4}-\d{2}-\d{2})\b/', $lower, $m) === 1) {
            try {
                $d = Carbon::parse($m[1], $tz)->startOfDay();

                return [
                    'start' => $d->toDateString(),
                    'end' => $d->copy()->addDay()->toDateString(),
                    'label' => $d->format('M j, Y'),
                ];
            } catch (\Throwable) {
                return null;
            }
        }

        if (preg_match('/\b(jan(?:uary)?|feb(?:ruary)?|mar(?:ch)?|apr(?:il)?|may|jun(?:e)?|jul(?:y)?|aug(?:ust)?|sep(?:t(?:ember)?)?|oct(?:ober)?|nov(?:ember)?|dec(?:ember)?)\s+(\d{1,2})(?:,?\s*(\d{4}))?\b/i', $lower, $m) === 1) {
            $year = $m[3] ?? Carbon::now($tz)->year;
            try {
                $d = Carbon::parse($m[1].' '.$m[2].' '.$year, $tz)->startOfDay();

                return [
                    'start' => $d->toDateString(),
                    'end' => $d->copy()->addDay()->toDateString(),
                    'label' => $d->format('M j, Y'),
                ];
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    private static function extractGuestCount(string $lower): ?int
    {
        if (preg_match('/\b(\d{1,3})\s*(?:guests?|pax|persons?|people|tao|katao)\b/i', $lower, $m) === 1) {
            return max(1, (int) $m[1]);
        }

        if (preg_match('/(?:para sa|good for|for)\s*(\d{1,3})\b/i', $lower, $m) === 1) {
            return max(1, (int) $m[1]);
        }

        return null;
    }

    private static function conflictingUnitIds(string $category, string $start, string $end): array
    {
        $column = match ($category) {
            'rooms' => 'room_id',
            'cottages' => 'cottage_id',
            'events' => 'event_hall_id',
            default => null,
        };

        if ($column === null) {
            return [];
        }

        $tz = BookingMonitoring::DISPLAY_TIMEZONE;
        $nowManila = Carbon::now($tz);

        if ($category === 'events') {
            $windowStart = Carbon::parse($start.' 00:00:00', $tz);
            $windowEnd = Carbon::parse($start.' 23:59:59', $tz);
        } else {
            $windowStart = Carbon::parse($start.' 14:00:00', $tz);
            $windowEnd = Carbon::parse($end.' 12:00:00', $tz);
        }

        $candidates = DB::table('bookings')
            ->whereNotNull($column)
            ->whereIn('status', ['pending', 'approved', 'expired'])
            ->whereNull('checked_out_at')
            ->where(function ($q): void {
                $q->whereNull('cancellation_status')
                    ->orWhere('cancellation_status', '!=', 'approved');
            })
            ->get();

        $conflictingIds = [];
        foreach ($candidates as $row) {
            [$exStart, $exEnd] = BookingMonitoring::resolveSchedule($row);
            if ($exStart === null || $exEnd === null) {
                continue;
            }

            $exBuffer = max(0, (int) ($row->cleaning_buffer_minutes ?? 0));
            $exEffectiveEnd = $exEnd->copy()->addMinutes($exBuffer);

            if ($row->status === 'expired' && $row->checked_out_at === null && $exStart->lte($nowManila)) {
                $overdueHoldEnd = $nowManila->copy()->addMinutes($exBuffer);
                if ($overdueHoldEnd->gt($exEffectiveEnd)) {
                    $exEffectiveEnd = $overdueHoldEnd;
                }
            }

            if ($exStart->lt($windowEnd) && $exEffectiveEnd->gt($windowStart)) {
                $conflictingIds[(int) $row->{$column}] = true;
            }
        }

        return array_keys($conflictingIds);
    }

    private static function formatPrice(float $price): string
    {
        return '₱'.number_format($price, 0);
    }

    private static function unitReply(object $item, ?array $dateRange, bool $tl): string
    {
        $statusOk = $item->status === 'available';
        $dateConflict = false;

        if ($statusOk && $dateRange !== null) {
            $conflicts = self::conflictingUnitIds($item->category, $dateRange['start'], $dateRange['end']);
            $dateConflict = \in_array((int) $item->id, $conflicts, true);
        }

        $price = self::formatPrice((float) $item->price).' / '.$item->unit_label;

        $guestWord = (int) $item->capacity === 1 ? 'guest' : 'guests';
        $offersList = ResortInventory::parseOffers($item->offers ?? null);
        $offersLine = $offersList !== []
            ? ($tl ? "\nKasamang offers: " : "\nIncluded offers: ").implode(', ', $offersList)
            : '';

        if ($tl) {
            $statusLine = ! $statusOk
                ? "Status: Hindi available ngayon ({$item->status})."
                : ($dateRange !== null
                    ? ($dateConflict ? "Status sa {$dateRange['label']}: May naka-book na po sa petsang ito." : "Status sa {$dateRange['label']}: Available at pwedeng i-book!")
                    : 'Status: Available para i-book.');
            $desc = trim((string) ($item->description ?? ''));
            $extra = $desc !== '' ? "\nDetalye: {$desc}" : '';

            return "{$item->name} ({$item->type})\nPresyo: {$price}\nCapacity: Hanggang {$item->capacity} {$guestWord}\n{$statusLine}{$offersLine}{$extra}";
        }

        $statusLine = ! $statusOk
            ? "Status: Currently unavailable ({$item->status})."
            : ($dateRange !== null
                ? ($dateConflict ? "Availability on {$dateRange['label']}: Already reserved for that date." : "Availability on {$dateRange['label']}: Available to book!")
                : 'Status: Available for booking.');
        $desc = trim((string) ($item->description ?? ''));
        $extra = $desc !== '' ? "\nDetails: {$desc}" : '';

        return "{$item->name} ({$item->type})\nRate: {$price}\nCapacity: Up to {$item->capacity} {$guestWord}\n{$statusLine}{$offersLine}{$extra}";
    }

    private static function categoryReply(array $inventory, string $category, bool $tl, ?string $roomType = null): string
    {
        $available = $inventory[$category]->where('status', 'available')->values();
        if ($category === 'rooms' && $roomType === 'air_conditioned') {
            $available = $available->filter(fn ($item) => str_contains(strtolower((string) $item->type), 'air'))->values();
        } elseif ($category === 'rooms' && $roomType === 'regular') {
            $available = $available->filter(fn ($item) => str_contains(strtolower((string) $item->type), 'regular'))->values();
        }

        $label = match ($category) {
            'rooms' => match ($roomType) {
                'air_conditioned' => $tl ? 'Available na Air Conditioned Rooms' : 'Available Air Conditioned Rooms',
                'regular' => $tl ? 'Available na Regular Rooms' : 'Available Regular Rooms',
                default => $tl ? 'Available na Rooms' : 'Available Rooms',
            },
            'cottages' => $tl ? 'Available na Cottages' : 'Available Cottages',
            default => $tl ? 'Available na Event Venues' : 'Available Event Venues',
        };

        if ($available->isEmpty()) {
            if ($category === 'rooms' && $roomType !== null) {
                $typeWord = $roomType === 'air_conditioned' ? 'Air Conditioned' : 'Regular';

                return $tl
                    ? "Wala pang nakalistang available na {$typeWord} Room sa system sa ngayon. Pwede po kayong tumingin ng lahat ng Rooms sa catalog."
                    : "There are currently no available {$typeWord} rooms listed. You can browse all Rooms in the catalog.";
            }

            return $tl
                ? "Sa ngayon po, wala pang nakalistang available na ".($category === 'events' ? 'Event Hall / Venue' : $category)." sa system. Pwede po kayong tumingin ng Rooms o Cottages sa catalog."
                : 'Right now, there are no available '.($category === 'events' ? 'Event Halls / Venues' : $category).' listed in the system. You can check our Rooms or Cottages in the catalog.';
        }

        $lines = [$label.':'];
        foreach ($available as $item) {
            $typeNote = $category === 'rooms' && ! empty($item->type) ? " ({$item->type})" : '';
            $lines[] = "• {$item->name}{$typeNote} — ".self::formatPrice((float) $item->price)." / {$item->unit_label} (up to {$item->capacity} guests)";
        }

        $lines[] = $tl
            ? "\nPwede kayong mag-book direkta sa {$category} page o itanong kung available ang isang petsa (hal. \"Available ba bukas?\")."
            : "\nYou can book directly from the {$category} page, or ask me about a specific date (e.g., \"Is anything available tomorrow?\").";

        return implode("\n", $lines);
    }

    private static function allRatesReply(array $inventory, bool $tl): string
    {
        $parts = [$tl ? "Narito ang live rates namin ngayon sa Mitchell's Park:" : "Here are our live rates at Mitchell's Park:"];

        foreach (['rooms' => 'Rooms', 'cottages' => 'Cottages', 'events' => 'Event Venues'] as $key => $heading) {
            $items = $inventory[$key]->where('status', 'available');
            if ($items->isEmpty()) {
                continue;
            }
            $parts[] = "\n{$heading}:";
            foreach ($items as $item) {
                $parts[] = "• {$item->name}: ".self::formatPrice((float) $item->price)." / {$item->unit_label} (max {$item->capacity} guests)";
            }
        }

        if (\count($parts) === 1) {
            return $tl
                ? 'Wala pang available na units sa database sa ngayon.'
                : 'There are currently no available units listed in the database.';
        }

        $parts[] = $tl
            ? "\nPara sa multi-night stays, ang total ay nights × rate per night."
            : "\nFor multi-night stays, the total is nights × rate per night.";

        return implode("\n", $parts);
    }

    private static function availabilityReply(array $inventory, ?array $dateRange, ?int $guestCount, string $lower, bool $tl): string
    {
        $tz = BookingMonitoring::DISPLAY_TIMEZONE;
        $checkDate = $dateRange ?? [
            'start' => Carbon::today($tz)->toDateString(),
            'end' => Carbon::tomorrow($tz)->toDateString(),
            'label' => $tl ? 'ngayong araw' : 'today',
        ];

        $categories = ['rooms', 'cottages', 'events'];
        if (self::matchesAny($lower, ['room', 'rooms', 'kuwarto', 'kwarto']) && ! self::matchesAny($lower, ['cottage', 'cottages', 'kubo'])) {
            $categories = ['rooms'];
        } elseif (self::matchesAny($lower, ['cottage', 'cottages', 'kubo']) && ! self::matchesAny($lower, ['room', 'rooms', 'kuwarto', 'kwarto'])) {
            $categories = ['cottages'];
        } elseif (self::matchesAny($lower, ['event', 'events', 'hall', 'venue'])) {
            $categories = ['events'];
        }

        $matches = [];
        foreach ($categories as $category) {
            $conflicts = self::conflictingUnitIds($category, $checkDate['start'], $checkDate['end']);
            foreach ($inventory[$category]->where('status', 'available') as $item) {
                if (\in_array((int) $item->id, $conflicts, true)) {
                    continue;
                }
                if ($guestCount !== null && (int) $item->capacity < $guestCount) {
                    continue;
                }
                $matches[] = "• {$item->name} — ".self::formatPrice((float) $item->price)." / {$item->unit_label} (up to {$item->capacity} guests)";
            }
        }

        if ($matches === []) {
            if ($guestCount !== null) {
                return $tl
                    ? "Wala pong nakitang available na pasok para sa {$guestCount} guests sa {$checkDate['label']}. Subukan pong i-check ang mas maliit na grupo o ibang petsa."
                    : "I didn't find an available listing that fits {$guestCount} guests for {$checkDate['label']}. Try another date or splitting into multiple units.";
            }

            return $tl
                ? "Sa petsang {$checkDate['label']}, fully booked o walang available sa napiling kategorya. Subukan po ang ibang petsa."
                : "No open units matched for {$checkDate['label']} in that category. Please try another date.";
        }

        $header = $tl
            ? "Mga available para sa {$checkDate['label']}".($guestCount !== null ? " ({$guestCount} guests)" : '').':'
            : "Available options for {$checkDate['label']}".($guestCount !== null ? " ({$guestCount} guests)" : '').':';

        return $header."\n".implode("\n", $matches);
    }

    private static function capacityRecommendationReply(array $inventory, int $guestCount, bool $tl): string
    {
        $options = [];
        foreach (['rooms', 'cottages', 'events'] as $category) {
            foreach ($inventory[$category]->where('status', 'available') as $item) {
                if ((int) $item->capacity >= $guestCount) {
                    $options[] = "• {$item->name} ({$item->type}) — max {$item->capacity} guests, ".self::formatPrice((float) $item->price)." / {$item->unit_label}";
                }
            }
        }

        if ($options === []) {
            return $tl
                ? "Sa ngayon, wala pong isang unit na kasya sa {$guestCount} guests. Pwede po kayong mag-book ng kombinasyon ng multiple rooms o cottages."
                : "Right now, no single listing has a capacity for {$guestCount} guests. You can combine multiple rooms or cottages for your group.";
        }

        $intro = $tl
            ? "Mga pwedeng kunin para sa {$guestCount} guests:"
            : "Options that fit {$guestCount} guests:";

        return $intro."\n".implode("\n", $options);
    }

    private static function customerBookingStatusReply(?User $user, bool $tl): string
    {
        if ($user === null) {
            return $tl
                ? 'Mag-log in po muna sa inyong account para ma-check ko ang eksaktong status ng booking at bayad ninyo.'
                : 'Please log in to your account first so I can check your exact booking and payment status.';
        }

        $bookings = DB::table('bookings')
            ->leftJoin('rooms', 'bookings.room_id', '=', 'rooms.id')
            ->leftJoin('cottages', 'bookings.cottage_id', '=', 'cottages.id')
            ->leftJoin('event_halls', 'bookings.event_hall_id', '=', 'event_halls.id')
            ->where('bookings.user_id', $user->id)
            ->select(
                'bookings.id',
                'bookings.status',
                'bookings.payment_status',
                'bookings.cancellation_status',
                'bookings.total_price',
                'bookings.check_in',
                'bookings.check_out',
                'bookings.event_date',
                'bookings.checked_out_at',
                DB::raw('COALESCE(rooms.room_name, cottages.cottage_name, event_halls.hall_name) AS item_name')
            )
            ->orderByDesc('bookings.created_at')
            ->limit(3)
            ->get();

        if ($bookings->isEmpty()) {
            return $tl
                ? 'Wala pa po kayong booking record sa inyong account. Pwede na kayong mag-book sa Rooms o Cottages page!'
                : 'You do not have any bookings on your account yet. You can start one from the Rooms or Cottages page!';
        }

        $lines = [$tl ? 'Narito ang pinakabagong booking(s) sa account ninyo:' : 'Here are the latest booking(s) on your account:'];
        foreach ($bookings as $b) {
            $name = $b->item_name ?: 'Unit';
            $dateText = $b->event_date
                ? Carbon::parse($b->event_date)->format('M j, Y')
                : Carbon::parse($b->check_in)->format('M j').'–'.Carbon::parse($b->check_out)->format('M j, Y');
            $pay = str_replace('_', ' ', (string) $b->payment_status);
            $status = $b->checked_out_at ? 'checked out' : str_replace('_', ' ', (string) $b->status);
            $extra = $b->cancellation_status && $b->cancellation_status !== 'none'
                ? " | Refund/Cancel: {$b->cancellation_status}"
                : '';
            $lines[] = "• #{$b->id} {$name} ({$dateText}) — Status: {$status} | Payment: {$pay} | Total: ".self::formatPrice((float) $b->total_price).$extra;
        }

        return implode("\n", $lines);
    }

    private static function howToBookReply(bool $tl): string
    {
        if ($tl) {
            return "Paano mag-book sa Mitchell's Park:\n1. Mag-log in o gumawa ng account.\n2. Pumili sa Rooms, Cottages, o Events (pwede ring gamitin ang date search).\n3. Ilagay ang check-in/check-out dates (o event schedule) at bilang ng guests.\n4. Bayaran ang total amount, ilagay ang Payment Reference, at i-upload ang payment screenshot (JPG/PNG/WEBP, max 5 MB).\n5. I-submit at hintayin ang pag-verify ng resort staff (makikita ang status sa My Bookings).";
        }

        return "How to book at Mitchell's Park:\n1. Log in or create an account.\n2. Browse Rooms, Cottages, or Events (or filter by your dates).\n3. Select your dates (or event time slot) and number of guests.\n4. Pay the full amount, enter your Payment Reference, and upload a payment screenshot (JPG/PNG/WEBP, max 5 MB).\n5. Submit and track approval in My Bookings.";
    }

    private static function paymentReply(bool $tl): string
    {
        if ($tl) {
            return "Tungkol sa bayad at verification:\n• Kailangang bayaran ang buong halaga (full amount) bago i-submit ang booking request.\n• Sa booking form, ilagay ang Payment Reference number at i-upload ang screenshot ng resibo (JPG, PNG, o WEBP hanggang 5 MB).\n• Magiging \"Pending verification\" muna ang bayad hanggang i-verify at i-approve ng admin.";
        }

        return "Payment & verification details:\n• Full payment is required when submitting your booking request.\n• Enter your Payment Reference and upload your receipt screenshot (JPG, PNG, or WEBP up to 5 MB).\n• Your payment stays \"Pending verification\" until the resort admin verifies it and approves your booking.";
    }

    private static function checkInOutReply(bool $tl): string
    {
        if ($tl) {
            return "Tungkol sa Check-in at Check-out:\n• Para sa Rooms at Cottages, pipiliin ninyo ang Check-in at Check-out dates sa pag-book (hindi pwedeng mas maaga o kapareho ang check-out sa check-in).\n• Para sa Events, may Start Time at End Time sa napiling Event Date.\n• Kapag approved na ang booking at nasa stay na kayo, pwede kayong mag-Check Out anytime gamit ang \"Check Out\" button sa Dashboard o My Bookings.";
        }

        return "Check-in & Check-out info:\n• For Rooms & Cottages, you choose your check-in and check-out dates when booking (check-out must be after check-in).\n• For Event Venues, you pick the event date plus start and end times.\n• Once your stay is approved and underway, you can click the \"Check Out\" button anytime in your Dashboard or My Bookings.";
    }

    private static function cancellationRefundReply(?User $user, bool $tl): string
    {
        $prefix = '';
        if ($user !== null) {
            $refund = DB::table('refund_requests')
                ->where('user_id', $user->id)
                ->orderByDesc('created_at')
                ->first();
            if ($refund !== null) {
                $prefix = $tl
                    ? "Latest refund request ninyo: Status = {$refund->status}, Requested = ".self::formatPrice((float) $refund->requested_amount).($refund->status === 'approved' ? ', Approved = '.self::formatPrice((float) $refund->approved_amount) : '')."\n\n"
                    : "Your latest refund request: Status = {$refund->status}, Requested = ".self::formatPrice((float) $refund->requested_amount).($refund->status === 'approved' ? ', Approved = '.self::formatPrice((float) $refund->approved_amount) : '')."\n\n";
            }
        }

        if ($tl) {
            return $prefix."Tungkol sa Cancellation at Refund:\n• Pumunta sa My Bookings at isumite ang Cancellation & Refund request (kailangan ng dahilan na may kahit 5 characters).\n• Pwede ito para sa pending o approved bookings, o sa rejected booking na may naisumiteng bayad.\n• Ire-review ng resort admin ang request at maaaring mag-apply ng inconvenience fee bago i-approve ang refund amount.";
        }

        return $prefix."Cancellation & Refund policy:\n• Open My Bookings and submit a cancellation/refund request with your reason (at least 5 characters).\n• Requests can be filed for pending or approved bookings, or rejected bookings with submitted payment proof.\n• Resort administrators review the request and set the final approved refund amount (an inconvenience fee may apply).";
    }

    private static function videoReply(bool $tl): string
    {
        $hasVideo = SiteVideo::current() !== null;

        if ($tl) {
            return $hasVideo
                ? 'Meron po tayong promo video sa home page — i-click lang ang "Watch Video" button sa banner!'
                : 'Wala pang active na promo video sa home page sa ngayon, pero makikita ninyo ang mga litrato at detalye ng bawat unit sa Rooms at Cottages pages.';
        }

        return $hasVideo
            ? 'We have a promo video on the home page — click the "Watch Video" button right on the hero banner!'
            : 'There is no active promo video uploaded right now, but you can view photos and details of each unit on our Rooms and Cottages pages.';
    }

    private static function supportReply(?User $user, bool $tl): string
    {
        if ($tl) {
            return $user !== null
                ? 'Naka-save po dito ang mensahe ninyo at nababasa rin ng resort admin team para sa anumang special request o katanungang pang-tao. Pwede rin akong tanungin ng presyo, availability, booking steps, o status ng booking ninyo 24/7!'
                : 'Available po ako 24/7 para sagutin ang presyo, availability, pag-book, at policies. Para makapag-send ng direktang mensahe sa resort admin team, mag-log in lang po muna.';
        }

        return $user !== null
            ? 'Your messages here are also saved for our resort admin team if you need human follow-up or directions. I can also answer rates, availability, booking steps, and your booking status 24/7!'
            : "I'm available 24/7 for rates, availability, booking instructions, and policies. If you'd like direct follow-up from our resort team, please log in first so your message saves to your account.";
    }

    private static function greetingReply(bool $tl): string
    {
        if ($tl) {
            return "Magandang araw! Ako ang 24/7 Assistant ng Mitchell's Park. Pwedeng-pwede po kayong magtanong sa Tagalog o English tungkol sa:\n• Presyo at listahan ng Rooms, Cottages, at Events\n• Availability (hal. \"Available ba bukas?\" o \"Para sa 4 guests\")\n• Paano mag-book at magbayad\n• Status ng booking, Check-out, at Refund";
        }

        return "Hi! I'm Mitchell's Park 24/7 Assistant. You can ask me in English or Tagalog about:\n• Room, Cottage & Event rates and capacities\n• Live availability (e.g., \"Available tomorrow?\" or \"For 4 guests\")\n• How to book and submit payment proof\n• Your booking status, Check-out, and Refunds";
    }

    private static function fallbackReply(?User $user, bool $tl): string
    {
        if ($tl) {
            $tail = $user !== null
                ? "\n\nNaka-save na rin po ang mensaheng ito para makita ng aming admin team."
                : '';

            return "Pasensya na po, gusto kong siguraduhing tama ang impormasyong ibibigay ko. Pwede po kayong magtanong ng:\n• \"Magkano ang rooms at cottages?\"\n• \"Available ba bukas?\"\n• \"Paano mag-book at magbayad?\"\n• \"Ano ang status ng booking ko?\" o \"Paano mag-refund?\"".$tail;
        }

        $tail = $user !== null
            ? "\n\nYour message is also saved in the admin inbox if our resort staff needs to follow up."
            : '';

        return "I want to make sure I give you accurate resort details! Try asking me:\n• \"What are your room and cottage rates?\"\n• \"Is anything available tomorrow for 4 guests?\"\n• \"How do I book and submit payment?\"\n• \"What is my booking status?\" or \"How do refunds work?\"".$tail;
    }

    private static function tryGeminiReply(string $question, array $inventory, ?User $user, bool $tl): ?string
    {
        $apiKey = config('services.gemini.api_key');
        if (! \is_string($apiKey) || trim($apiKey) === '' || app()->runningUnitTests()) {
            return null;
        }

        $model = (string) config('services.gemini.model', 'gemini-2.0-flash');
        $contextLines = [];

        foreach (['rooms' => 'Rooms', 'cottages' => 'Cottages', 'events' => 'Event Venues'] as $key => $label) {
            foreach ($inventory[$key] as $item) {
                $contextLines[] = "{$label}: {$item->name} | status={$item->status} | capacity={$item->capacity} | price=".self::formatPrice((float) $item->price)."/{$item->unit_label}";
            }
        }

        $system = "You are the 24/7 customer support chatbot for Mitchell's Park Resort & Staycation. "
            ."Reply concisely in ".($tl ? 'Tagalog/Taglish' : 'English').". "
            ."ONLY state facts present in this live database summary or booking policy: "
            ."Full payment + receipt screenshot (max 5 MB JPG/PNG/WEBP) is required on booking; admins verify payment before approval; "
            ."customers can request cancellation/refund in My Bookings and check out anytime via the Check Out button. "
            ."Never invent phone numbers, street addresses, pools/amenities not listed, or fake prices.\n"
            ."LIVE INVENTORY:\n".implode("\n", $contextLines);

        try {
            $response = Http::timeout(6)->post(
                'https://generativelanguage.googleapis.com/v1beta/models/'.urlencode($model).':generateContent?key='.urlencode(trim($apiKey)),
                [
                    'systemInstruction' => ['parts' => [['text' => $system]]],
                    'contents' => [['role' => 'user', 'parts' => [['text' => $question]]]],
                    'generationConfig' => ['temperature' => 0.2, 'maxOutputTokens' => 280],
                ]
            );

            $text = $response->json('candidates.0.content.parts.0.text');

            return \is_string($text) && trim($text) !== '' ? trim($text) : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
