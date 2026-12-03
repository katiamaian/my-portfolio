<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_update_profile_and_upload_a_photo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Edit your profile')
            ->assertSee('Edit profile');

        $this->patch(route('profile.update'), [
            'name' => 'Updated Guest',
            'phone' => '555-0101',
            'profile_photo' => UploadedFile::fake()->createWithContent(
                'profile.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/oQAAAABJRU5ErkJggg==')
            ),
        ])->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status');

        $user->refresh();

        $this->assertSame('Updated Guest', $user->name);
        $this->assertSame('555-0101', $user->phone);
        $this->assertNotNull($user->profile_photo_path);
        Storage::disk('public')->assertExists($user->profile_photo_path);

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('profile-photos/'.$user->getKey(), false);
    }

    public function test_profile_photo_must_be_an_image(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->patch(route('profile.update'), [
                'name' => 'Updated Guest',
                'profile_photo' => UploadedFile::fake()->create('document.txt', 10, 'text/plain'),
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('profile_photo');

        $this->assertSame($user->name, $user->fresh()->name);
        $this->assertNull($user->fresh()->profile_photo_path);
    }
}
