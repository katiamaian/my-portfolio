<?php

namespace App\Http\Controllers;

use App\Support\SiteVideo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View|RedirectResponse
    {
        if (auth()->check()) {
            return redirect()->route(auth()->user()->isAdmin() ? 'admin.dashboard' : 'dashboard');
        }

        $rooms = DB::table('rooms')
            ->where('status', 'available')
            ->orderBy('room_name')
            ->limit(2)
            ->get()
            ->map(static fn (object $item): object => (object) [
                'name' => $item->room_name,
                'type' => $item->room_type,
                'capacity' => $item->capacity,
                'beds' => '1 Queen Bed',
                'price' => $item->price,
                'image' => $item->image,
                'category' => 'rooms',
                'id' => $item->id,
            ]);

        $cottages = DB::table('cottages')
            ->where('status', 'available')
            ->orderBy('cottage_name')
            ->limit(2)
            ->get()
            ->map(static fn (object $item): object => (object) [
                'name' => $item->cottage_name,
                'type' => 'Cottage',
                'capacity' => $item->capacity,
                'beds' => '2 Beds',
                'price' => $item->price,
                'image' => $item->image,
                'category' => 'cottages',
                'id' => $item->id,
            ]);

        return view('home', [
            'featuredItems' => $rooms->concat($cottages)->take(4),
            'promoVideo' => SiteVideo::current(),
        ]);
    }

    public function csrfToken(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()
            ->json([
                'token' => csrf_token(),
                'authenticated' => $user !== null,
                'redirect' => $user ? route($user->isAdmin() ? 'admin.dashboard' : 'dashboard') : null,
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }
}
