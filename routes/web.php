<?php

use App\Http\Controllers\AdminBookingController;
use App\Http\Controllers\AdminChatController;
use App\Http\Controllers\AdminCustomerController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminInventoryController;
use App\Http\Controllers\AdminRefundController;
use App\Http\Controllers\AdminSalesController;
use App\Http\Controllers\AdminVideoController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CustomerChatController;
use App\Http\Controllers\CustomerDashboardController;
use App\Http\Controllers\CustomerProfileController;
use App\Http\Controllers\CustomerRefundController;
use App\Http\Controllers\GuestCatalogController;
use App\Http\Middleware\AddAdminSecurityHeaders;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Support\SiteVideo;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;

Route::get('/', function () {
    if (! auth()->check()) {
        $rooms = DB::table('rooms')
            ->where('status', 'available')
            ->orderBy('room_name')
            ->limit(2)
            ->get()
            ->map(fn ($item) => (object) [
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
            ->map(fn ($item) => (object) [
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

    return redirect()->route(auth()->user()->isAdmin() ? 'admin.dashboard' : 'dashboard');
})->name('home');

Route::get('/rooms', [GuestCatalogController::class, 'rooms'])->name('rooms');
Route::get('/cottages', [GuestCatalogController::class, 'cottages'])->name('cottages');
Route::get('/events', [GuestCatalogController::class, 'events'])->name('events');
Route::get('/book', [BookingController::class, 'start'])->name('booking.start');
Route::get('/bookings', [BookingController::class, 'index'])->middleware('auth')->name('bookings.index');
Route::get('/dashboard', [CustomerDashboardController::class, 'index'])
    ->middleware('auth')
    ->name('dashboard');
Route::get('/dashboard/monitoring-feed', [CustomerDashboardController::class, 'monitoringFeed'])
    ->middleware('auth')
    ->name('dashboard.monitoring');
Route::get('/profile', [CustomerProfileController::class, 'edit'])
    ->middleware('auth')
    ->name('profile.edit');
Route::patch('/profile', [CustomerProfileController::class, 'update'])
    ->middleware('auth')
    ->name('profile.update');
Route::middleware([AddAdminSecurityHeaders::class, 'auth', EnsureUserIsAdmin::class])
    ->prefix('/admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/analytics', [AdminDashboardController::class, 'analytics'])->name('dashboard.analytics');
        Route::get('/monitoring/feed', [AdminDashboardController::class, 'monitoringFeed'])->name('monitoring.feed');
        Route::get('/calendar/availability', [AdminDashboardController::class, 'calendarAvailability'])->name('calendar.availability');
        Route::get('/bookings', [AdminBookingController::class, 'index'])->name('bookings.index');
        Route::patch('/bookings/{booking}', [AdminBookingController::class, 'updateReservation'])
            ->whereNumber('booking')
            ->name('bookings.update');
        Route::post('/bookings/{booking}/cancel', [AdminBookingController::class, 'cancel'])
            ->whereNumber('booking')
            ->name('bookings.cancel');
        Route::post('/bookings/{booking}/check-in', [AdminBookingController::class, 'checkIn'])
            ->whereNumber('booking')
            ->name('bookings.check-in');
        Route::post('/bookings/{booking}/check-out', [AdminBookingController::class, 'checkOut'])
            ->whereNumber('booking')
            ->name('bookings.check-out');
        Route::post('/booking-extensions/{extension}/review', [AdminBookingController::class, 'reviewExtension'])
            ->whereNumber('extension')
            ->name('extensions.review');
        Route::patch('/bookings/{booking}/status', [AdminBookingController::class, 'updateStatus'])
            ->whereNumber('booking')
            ->name('bookings.status');
        Route::get('/bookings/{booking}/payment-proof', [AdminBookingController::class, 'paymentProof'])
            ->whereNumber('booking')
            ->name('bookings.payment-proof');

        Route::get('/inventory/{category}', [AdminInventoryController::class, 'index'])
            ->whereIn('category', ['rooms', 'cottages', 'events'])
            ->name('inventory.index');
        Route::get('/inventory/{category}/create', [AdminInventoryController::class, 'create'])
            ->whereIn('category', ['rooms', 'cottages', 'events'])
            ->name('inventory.create');
        Route::post('/inventory/{category}', [AdminInventoryController::class, 'store'])
            ->whereIn('category', ['rooms', 'cottages', 'events'])
            ->name('inventory.store');
        Route::get('/inventory/{category}/{item}/edit', [AdminInventoryController::class, 'edit'])
            ->whereIn('category', ['rooms', 'cottages', 'events'])
            ->whereNumber('item')
            ->name('inventory.edit');
        Route::put('/inventory/{category}/{item}', [AdminInventoryController::class, 'update'])
            ->whereIn('category', ['rooms', 'cottages', 'events'])
            ->whereNumber('item')
            ->name('inventory.update');
        Route::delete('/inventory/{category}/{item}', [AdminInventoryController::class, 'destroy'])
            ->whereIn('category', ['rooms', 'cottages', 'events'])
            ->whereNumber('item')
            ->name('inventory.destroy');

        Route::get('/customers', [AdminCustomerController::class, 'index'])->name('customers.index');
        Route::get('/customers/{customer}', [AdminCustomerController::class, 'show'])
            ->whereNumber('customer')
            ->name('customers.show');
        Route::get('/refunds', [AdminRefundController::class, 'index'])->name('refunds.index');
        Route::patch('/refunds/{refund}', [AdminRefundController::class, 'update'])
            ->whereNumber('refund')
            ->name('refunds.update');
        Route::get('/messages', [AdminChatController::class, 'index'])->name('messages.index');
        Route::get('/messages/{customer}', [AdminChatController::class, 'show'])
            ->whereNumber('customer')
            ->name('messages.show');
        Route::post('/messages/{customer}', [AdminChatController::class, 'store'])
            ->whereNumber('customer')
            ->name('messages.store');

        Route::get('/sales', [AdminSalesController::class, 'index'])->name('sales.index');
        Route::get('/sales/export', [AdminSalesController::class, 'exportCsv'])->name('sales.export');

        Route::get('/video', [AdminVideoController::class, 'edit'])->name('video.edit');
        Route::put('/video', [AdminVideoController::class, 'update'])->name('video.update');
    });
Route::post('/chatbot/ask', [CustomerChatController::class, 'askGuest'])
    ->middleware('throttle:30,1')
    ->name('chatbot.ask');
Route::get('/messages', [CustomerChatController::class, 'index'])
    ->middleware('auth')
    ->name('messages.index');
Route::post('/messages/read', [CustomerChatController::class, 'markRead'])
    ->middleware('auth')
    ->name('messages.read');
Route::post('/messages', [CustomerChatController::class, 'store'])
    ->middleware('auth')
    ->name('messages.store');
Route::post('/bookings/{booking}/refund-request', [CustomerRefundController::class, 'store'])
    ->middleware('auth')
    ->whereNumber('booking')
    ->name('bookings.refund-request');
Route::post('/bookings/{booking}/extend', [BookingController::class, 'requestExtension'])
    ->middleware('auth')
    ->whereNumber('booking')
    ->name('bookings.extend');
Route::get('/bookings/{booking}/extend/check', [BookingController::class, 'checkExtension'])
    ->middleware('auth')
    ->whereNumber('booking')
    ->name('bookings.extend.check');
Route::post('/bookings/{booking}/check-out', [BookingController::class, 'checkOut'])
    ->middleware('auth')
    ->whereNumber('booking')
    ->name('bookings.check-out');
Route::get('/book/availability-check', [BookingController::class, 'availabilityCheck'])
    ->middleware('auth')
    ->name('booking.availability-check');
Route::get('/{category}/{item}', [GuestCatalogController::class, 'show'])
    ->whereIn('category', ['rooms', 'cottages', 'events'])
    ->whereNumber('item')
    ->name('inventory.show');
Route::get('/book/{category}/{item}', [BookingController::class, 'create'])
    ->middleware('auth')
    ->whereIn('category', ['rooms', 'cottages', 'events'])
    ->whereNumber('item')
    ->name('booking.create');
Route::post('/book/{category}/{item}', [BookingController::class, 'store'])
    ->middleware('auth')
    ->whereIn('category', ['rooms', 'cottages', 'events'])
    ->whereNumber('item')
    ->name('booking.store');

Route::get('/auth/google/redirect', [AuthController::class, 'redirectToGoogle'])->name('google.redirect');
Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('google.callback');
Route::post('/auth/firebase', [AuthController::class, 'handleFirebaseSignIn'])
    ->middleware('throttle:login')
    ->name('firebase.auth');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:login')
    ->name('login.store');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])
    ->middleware('throttle:10,1')
    ->name('register.store');
Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])
    ->middleware('guest')
    ->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])
    ->middleware(['guest', 'throttle:5,1'])
    ->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])
    ->middleware('guest')
    ->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])
    ->middleware('guest')
    ->name('password.update');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/csrf-token', function () {
    return response()
        ->json(['token' => csrf_token()])
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
})->name('csrf.token');
