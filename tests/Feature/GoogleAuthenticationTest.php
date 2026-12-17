<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class GoogleAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_has_a_google_sign_in_link(): void
    {
        config([
            'services.firebase.api_key' => null,
            'services.firebase.auth_domain' => null,
            'services.firebase.project_id' => null,
        ]);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('google.redirect'), false)
            ->assertSee('class="google-signin-icon"', false)
            ->assertSee('Continue with Google');
    }

    public function test_google_sign_in_creates_a_customer_account(): void
    {
        $this->fakeGoogleUser([
            'id' => 'google-user-123',
            'name' => 'Google Guest',
            'email' => 'google.guest@example.com',
            'email_verified' => true,
        ]);

        $this->get(route('google.callback'))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'name' => 'Google Guest',
            'email' => 'google.guest@example.com',
            'google_id' => 'google-user-123',
            'role' => 'customer',
        ]);
        $this->assertNotNull(User::query()->where('google_id', 'google-user-123')->firstOrFail()->email_verified_at);
    }

    public function test_google_sign_in_links_an_existing_account_without_changing_its_role(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'role' => 'admin',
        ]);

        $this->fakeGoogleUser([
            'id' => 'google-admin-123',
            'email' => 'admin@example.com',
            'email_verified' => true,
        ]);

        $this->get(route('google.callback'))
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'google_id' => 'google-admin-123',
            'role' => 'admin',
        ]);
    }

    public function test_google_sign_in_rejects_an_unverified_email(): void
    {
        $this->fakeGoogleUser([
            'id' => 'unverified-google-user',
            'email' => 'unverified@example.com',
            'email_verified' => false,
        ]);

        $this->get(route('google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'unverified@example.com']);
    }

    public function test_google_sign_in_reports_missing_oauth_credentials(): void
    {
        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
            'services.google.redirect' => null,
        ]);

        $this->get(route('google.redirect'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');
    }

    public function test_google_redirect_uses_the_configured_provider(): void
    {
        config([
            'services.google.client_id' => 'client-id',
            'services.google.client_secret' => 'client-secret',
            'services.google.redirect' => 'http://localhost/auth/google/callback',
        ]);

        $provider = \Mockery::mock(Provider::class);
        $provider->shouldReceive('redirect')
            ->once()
            ->andReturn(redirect('https://accounts.google.com/authorize'));

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($provider);

        $this->get(route('google.redirect'))
            ->assertRedirect('https://accounts.google.com/authorize');
    }

    public function test_google_sign_in_does_not_replace_an_existing_google_link(): void
    {
        $user = User::factory()->create([
            'email' => 'linked@example.com',
            'google_id' => 'original-google-id',
        ]);

        $this->fakeGoogleUser([
            'id' => 'different-google-id',
            'email' => 'linked@example.com',
            'email_verified' => true,
        ]);

        $this->get(route('google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'google_id' => 'original-google-id',
        ]);
    }

    private function fakeGoogleUser(array $attributes): void
    {
        $googleUser = GoogleUser::fake($attributes);
        $provider = \Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($googleUser);

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($provider);
    }
}
