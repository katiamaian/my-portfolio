<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\FirebaseIdTokenVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;

class AuthController extends Controller
{
    public static function googleOAuthConfigured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect'));
    }

    public function showLogin(): Response
    {
        return $this->noStoreAuthView('auth.login', [
            'googleEnabled' => self::googleOAuthConfigured(),
        ]);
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
        $request->session()->flash('mpark_fresh_login', true);

        return redirect()->route($request->user()->isAdmin() ? 'admin.dashboard' : 'dashboard');
    }

    public function redirectToGoogle(): RedirectResponse
    {
        if (! self::googleOAuthConfigured()) {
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
        $user = $this->resolveExternalUser('google_id', $googleId, $email, (string) $googleUser->getName());
        if ($user === null) {
            return redirect()->route('login')->withErrors([
                'google' => 'This email is already linked to a different Google account.',
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->flash('mpark_fresh_login', true);

        return redirect()->route($user->isAdmin() ? 'admin.dashboard' : 'dashboard');
    }

    public function handleFirebaseSignIn(Request $request, FirebaseIdTokenVerifier $verifier): JsonResponse
    {
        if (! FirebaseIdTokenVerifier::isConfigured()) {
            return response()->json([
                'message' => 'Firebase sign-in is not configured. Add your Firebase settings to the .env file.',
            ], 503);
        }

        $validated = $request->validate([
            'id_token' => ['required', 'string'],
        ]);

        try {
            $claims = $verifier->verify($validated['id_token']);
        } catch (\Throwable $exception) {
            return response()->json([
                'message' => 'Google sign-in could not be verified. Please try again with a verified Google account.',
            ], 422);
        }

        $user = $this->resolveExternalUser('firebase_uid', $claims['uid'], $claims['email'], $claims['name']);
        if ($user === null) {
            return response()->json([
                'message' => 'This email is already linked to a different Google account.',
            ], 422);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->flash('mpark_fresh_login', true);

        return response()->json([
            'redirect' => route($user->isAdmin() ? 'admin.dashboard' : 'dashboard'),
        ]);
    }

    private function resolveExternalUser(string $column, string $externalId, string $email, string $rawName): ?User
    {
        $user = User::query()->where($column, $externalId)->first()
            ?? User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if ($user && $user->{$column} !== null && $user->{$column} !== $externalId) {
            return null;
        }

        if (! $user) {
            $name = trim($rawName);

            $user = new User([
                'name' => $name !== '' ? $name : Str::before($email, '@'),
                'email' => $email,
                'password' => Str::random(40),
            ]);
            $user->forceFill([
                'role' => 'customer',
                $column => $externalId,
                'email_verified_at' => Carbon::now(),
            ]);
            $user->save();

            return $user;
        }

        if ($user->{$column} === null) {
            $user->forceFill([
                $column => $externalId,
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();
        }

        return $user;
    }

    public function showRegister(): Response
    {
        return $this->noStoreAuthView('auth.register', [
            'googleEnabled' => self::googleOAuthConfigured(),
        ]);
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
        $request->session()->flash('mpark_fresh_login', true);

        return redirect()->route('dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function showForgotPassword(): Response
    {
        return $this->noStoreAuthView('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        Password::sendResetLink($validated);

        $hint = config('mail.default') === 'log'
            ? ' If your email is registered, the reset link was written to storage/logs/laravel.log (local mail mode).'
            : ' If your email is registered, a password reset link has been sent.';

        return back()->with('status', trim($hint));
    }

    public function showResetPassword(Request $request, string $token): Response
    {
        return $this->noStoreAuthView('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    /**
     * Render auth views with no-store headers so pressing Back after login never serves cached forms.
     *
     * @param  array<string, mixed>  $data
     */
    private function noStoreAuthView(string $view, array $data = []): Response
    {
        return response()
            ->view($view, $data)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            $validated,
            static function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()
                ->route('login')
                ->with('status', __($status));
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => __($status)]);
    }
}
