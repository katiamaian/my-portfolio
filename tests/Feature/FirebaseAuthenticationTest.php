<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\FirebaseIdTokenVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FirebaseAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_register_pages_render_firebase_google_button_when_configured(): void
    {
        config([
            'services.firebase.api_key' => 'firebase-api-key',
            'services.firebase.auth_domain' => 'mitchells-park.firebaseapp.com',
            'services.firebase.project_id' => 'mitchells-park',
        ]);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-firebase-google-btn', false)
            ->assertSee(json_encode(route('firebase.auth')), false)
            ->assertSee('Continue with Google');

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('data-firebase-google-btn', false)
            ->assertSee('Continue with Google');
    }

    public function test_firebase_sign_in_creates_a_customer_account(): void
    {
        config([
            'services.firebase.api_key' => 'firebase-api-key',
            'services.firebase.auth_domain' => 'mitchells-park.firebaseapp.com',
            'services.firebase.project_id' => 'mitchells-park',
        ]);

        $verifier = \Mockery::mock(FirebaseIdTokenVerifier::class);
        $verifier->shouldReceive('verify')
            ->once()
            ->with('valid-firebase-token')
            ->andReturn([
                'uid' => 'firebase-uid-123',
                'email' => 'firebase.guest@example.com',
                'name' => 'Firebase Guest',
                'email_verified' => true,
            ]);
        $this->app->instance(FirebaseIdTokenVerifier::class, $verifier);

        $this->postJson(route('firebase.auth'), ['id_token' => 'valid-firebase-token'])
            ->assertOk()
            ->assertJson(['redirect' => route('dashboard')]);

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'name' => 'Firebase Guest',
            'email' => 'firebase.guest@example.com',
            'firebase_uid' => 'firebase-uid-123',
            'role' => 'customer',
        ]);
    }

    public function test_firebase_sign_in_links_existing_admin_without_changing_role(): void
    {
        config([
            'services.firebase.api_key' => 'firebase-api-key',
            'services.firebase.auth_domain' => 'mitchells-park.firebaseapp.com',
            'services.firebase.project_id' => 'mitchells-park',
        ]);

        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'role' => 'admin',
        ]);

        $verifier = \Mockery::mock(FirebaseIdTokenVerifier::class);
        $verifier->shouldReceive('verify')
            ->once()
            ->with('admin-firebase-token')
            ->andReturn([
                'uid' => 'firebase-admin-uid',
                'email' => 'admin@example.com',
                'name' => 'Admin',
                'email_verified' => true,
            ]);
        $this->app->instance(FirebaseIdTokenVerifier::class, $verifier);

        $this->postJson(route('firebase.auth'), ['id_token' => 'admin-firebase-token'])
            ->assertOk()
            ->assertJson(['redirect' => route('admin.dashboard')]);

        $this->assertAuthenticatedAs($admin);
        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'firebase_uid' => 'firebase-admin-uid',
            'role' => 'admin',
        ]);
    }

    public function test_firebase_sign_in_rejects_invalid_tokens(): void
    {
        config([
            'services.firebase.api_key' => 'firebase-api-key',
            'services.firebase.auth_domain' => 'mitchells-park.firebaseapp.com',
            'services.firebase.project_id' => 'mitchells-park',
        ]);

        $verifier = \Mockery::mock(FirebaseIdTokenVerifier::class);
        $verifier->shouldReceive('verify')
            ->once()
            ->andThrow(new \UnexpectedValueException('Invalid token'));
        $this->app->instance(FirebaseIdTokenVerifier::class, $verifier);

        $this->postJson(route('firebase.auth'), ['id_token' => 'bad-token'])
            ->assertStatus(422);

        $this->assertGuest();
    }
}
