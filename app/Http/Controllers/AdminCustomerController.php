<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminCustomerController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['q'] ?? '');

        $bookingCounts = DB::table('bookings')
            ->select('user_id', DB::raw('COUNT(*) AS booking_count'))
            ->groupBy('user_id');

        $query = DB::table('users')
            ->leftJoinSub($bookingCounts, 'booking_counts', 'users.id', '=', 'booking_counts.user_id')
            ->where('users.role', 'customer')
            ->select(
                'users.id',
                'users.name',
                'users.email',
                'users.phone',
                'users.profile_photo_path',
                'users.created_at',
                DB::raw('COALESCE(booking_counts.booking_count, 0) AS booking_count')
            );

        if ($search !== '') {
            $query->where(function ($customerQuery) use ($search): void {
                $term = '%'.$search.'%';
                $customerQuery
                    ->where('users.name', 'like', $term)
                    ->orWhere('users.email', 'like', $term)
                    ->orWhere('users.phone', 'like', $term);
            });
        }

        return view('admin.customers.index', [
            'customers' => $query->orderByDesc('users.created_at')->paginate(15)->withQueryString(),
            'customerCount' => DB::table('users')->where('role', 'customer')->count(),
            'search' => $search,
        ]);
    }

    public function show(int $customer): View
    {
        return view('admin.customers.show', [
            'customer' => User::query()
                ->where('role', 'customer')
                ->findOrFail($customer),
        ]);
    }
}
