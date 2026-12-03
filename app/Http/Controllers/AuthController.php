<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'These credentials do not match our records.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->route($request->user()->isAdmin() ? 'admin.dashboard' : 'dashboard');
    }

    public function redirectToGoogle(): RedirectResponse
    {
        if (
            ! filled(config('services.google.client_id'))
            || ! filled(config('services.google.client_secret'))
            || ! filled(config('services.google.redirect'))
        ) {
            return redirect()->route('login')->withErrors([
                'google' => 'Google sign-in is not configured. Add the Google OAuth credentials to your .env file.',
            ]);
        }

        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        if ($request->filled('error')) {
            return redirect()->route('login')->withErrors([
                'google' => 'Google sign-in was cancelled. Try again if you want to continue.',
            ]);
        }

        $googleUser = Socialite::driver('google')->user();

        if (! ($googleUser instanceof GoogleUser)) {
            throw new \UnexpectedValueException('Google returned an unsupported user profile.');
        }

        $googleId = $googleUser->getId();
        $email = $googleUser->getEmail();
        $profile = $googleUser->getRaw();
        $emailIsVerified = $profile['email_verified'] ?? $profile['verified_email'] ?? false;

        if (! \is_string($googleId) || $googleId === '' || ! \is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL) || $emailIsVerified !== true) {
            return redirect()->route('login')->withErrors([
                'google' => 'Google sign-in requires a verified email address. Please use a verified Google account.',
            ]);
        }

        $email = strtolower($email);
        $user = User::query()->where('google_id', $googleId)->first()
            ?? User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if ($user && $user->google_id !== null && $user->google_id !== $googleId) {
            return redirect()->route('login')->withErrors([
                'google' => 'This email is already linked to a different Google account.',
            ]);
        }

        if (! $user) {
            $name = trim((string) $googleUser->getName());

            $user = new User([
                'name' => $name !== '' ? $name : Str::before($email, '@'),
                'email' => $email,
                'google_id' => $googleId,
                'password' => Str::random(40),
            ]);
            $user->forceFill(['role' => 'customer']);
            $user->email_verified_at = Carbon::now();
            $user->save();
        } elseif ($user->google_id === null) {
            $user->forceFill([
                'google_id' => $googleId,
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($user->isAdmin() ? 'admin.dashboard' : 'dashboard');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create($validated);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
