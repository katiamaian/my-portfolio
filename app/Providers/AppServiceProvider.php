<?php

namespace App\Providers;

use App\View\Composers\AdminNavigationComposer;
use App\View\Composers\CustomerNavigationComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request): array {
            $email = $request->input('email');
            $email = \is_string($email) ? Str::transliterate(Str::lower($email)) : '';

            return [
                Limit::perMinute(5)->by($email.'|'.$request->ip()),
                Limit::perMinute(30)->by('ip:'.$request->ip()),
            ];
        });

        View::composer('layouts.admin-navigation', AdminNavigationComposer::class);
        View::composer('layouts.customer-navigation', CustomerNavigationComposer::class);

        View::composer('layouts.customer-chat-widget', function ($view): void {
            $user = auth()->user();

            $view->with('customerChatMessages', $user && ! $user->isAdmin()
                ? DB::table('chat_messages')
                    ->where('customer_id', $user->getAuthIdentifier())
                    ->orderBy('created_at')
                    ->orderBy('id')
                    ->get()
                : collect());
        });
    }
}
