<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        \Illuminate\Auth\Middleware\RedirectIfAuthenticated::redirectUsing(function (\Illuminate\Http\Request $request): string {
            $user = $request->user();

            return ($user && $user->isAdmin())
                ? route('admin.dashboard')
                : route('dashboard');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (\Symfony\Component\HttpFoundation\Response $response, \Throwable $exception, \Illuminate\Http\Request $request) {
            if ($response->getStatusCode() !== 419) {
                return $response;
            }

            if ($request->hasSession()) {
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Your session expired and was refreshed. Please try again.',
                    'csrf_token' => csrf_token(),
                ], 419);
            }

            if ($request->is('logout')) {
                return redirect()->route('home');
            }

            $previous = url()->previous();
            if (! $request->headers->has('referer') || $previous === $request->fullUrl()) {
                $previous = match (true) {
                    $request->is('login') => route('login'),
                    $request->is('register') => route('register'),
                    default => route('home'),
                };
            }

            return redirect($previous)
                ->withInput($request->except(['password', 'password_confirmation', '_token']))
                ->withErrors(['session' => 'Your page session timed out and was refreshed. Please submit again.']);
        });
    })->create();
