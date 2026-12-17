<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\ResortInventory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ListingGalleryTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, string> */
    private array $createdUploadPaths = [];

    protected function tearDown(): void
    {
        foreach ($this->createdUploadPaths as $relativePath) {
            $fullPath = public_path($relativePath);
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }
        $this->createdUploadPaths = [];

        parent::tearDown();
    }

    public function test_admin_can_upload_multiple_gallery_photos_and_guests_see_gallery(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->post(route('admin.inventory.store', ['category' => 'rooms']), [
            'room_name' => 'Poolside Family Suite',
            'room_type' => 'Air Conditioned',
            'description' => 'Spacious poolside room with veranda.',
            'capacity' => 6,
            'daily_rate' => 3800,
            'hourly_rate' => 250,
            'min_hours' => 1,
            'max_hours' => 72,
            'min_days' => 1,
            'max_days' => 60,
            'status' => 'available',
            'image' => $this->fakePng('cover.png'),
            'gallery_images' => [
                $this->fakePng('bathroom.png'),
                $this->fakePng('veranda.png'),
            ],
        ]);

        $response->assertRedirect(route('admin.inventory.index', ['category' => 'rooms']));

        $room = DB::table('rooms')->where('room_name', 'Poolside Family Suite')->first();
        $this->assertNotNull($room);

        $allImages = ResortInventory::allImages($room);
        $this->trackUploads($allImages);

        $this->assertCount(3, $allImages);
        foreach ($allImages as $imgPath) {
            $this->assertFileExists(public_path($imgPath));
        }

        // Catalog index shows photo count badge
        $this->get(route('rooms'))
            ->assertOk()
            ->assertSee('Poolside Family Suite')
            ->assertSee('3 photos');

        // Listing detail page shows gallery counter, thumbnails, and lightbox
        $detailResponse = $this->get(route('inventory.show', ['category' => 'rooms', 'item' => $room->id]))
            ->assertOk()
            ->assertSee('1 / 3')
            ->assertSee('data-listing-gallery', false)
            ->assertSee('id="listing-lightbox"', false);

        foreach ($allImages as $imgPath) {
            $detailResponse->assertSee($imgPath, false);
        }
    }

    public function test_admin_can_swap_cover_photo_and_remove_gallery_photos(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->post(route('admin.inventory.store', ['category' => 'cottages']), [
            'cottage_name' => 'Bamboo Lagoon Cottage',
            'capacity' => 10,
            'daily_rate' => 2200,
            'min_hours' => 1,
            'max_hours' => 72,
            'min_days' => 1,
            'max_days' => 60,
            'status' => 'available',
            'image' => $this->fakePng('cover.png'),
            'gallery_images' => [
                $this->fakePng('pic1.png'),
                $this->fakePng('pic2.png'),
            ],
        ])->assertRedirect();

        $cottage = DB::table('cottages')->where('cottage_name', 'Bamboo Lagoon Cottage')->first();
        $originalCover = $cottage->image;
        $gallery = ResortInventory::parseGalleryImages($cottage->gallery_images);
        $this->trackUploads(array_merge([$originalCover], $gallery));

        $newCover = $gallery[0];
        $photoToRemove = $gallery[1];

        $this->actingAs($admin)->put(route('admin.inventory.update', ['category' => 'cottages', 'item' => $cottage->id]), [
            'cottage_name' => 'Bamboo Lagoon Cottage',
            'capacity' => 10,
            'daily_rate' => 2200,
            'min_hours' => 1,
            'max_hours' => 72,
            'min_days' => 1,
            'max_days' => 60,
            'status' => 'available',
            'make_cover_image' => $newCover,
            'remove_gallery_images' => [$photoToRemove],
        ])->assertRedirect();

        $updated = DB::table('cottages')->where('id', $cottage->id)->first();
        $updatedGallery = ResortInventory::parseGalleryImages($updated->gallery_images);

        $this->assertSame($newCover, $updated->image);
        $this->assertSame([$originalCover], $updatedGallery);
        $this->assertFileDoesNotExist(public_path($photoToRemove));
        $this->assertFileExists(public_path($newCover));
        $this->assertFileExists(public_path($originalCover));
    }

    public function test_gallery_enforces_maximum_of_six_additional_photos(): void
    {
        $admin = $this->createAdmin();

        $tooMany = [];
        for ($i = 1; $i <= 7; $i++) {
            $tooMany[] = $this->fakePng("extra-{$i}.png");
        }

        $this->actingAs($admin)->post(route('admin.inventory.store', ['category' => 'events']), [
            'hall_name' => 'Garden Pavilion',
            'capacity' => 80,
            'daily_rate' => 9500,
            'min_hours' => 1,
            'max_hours' => 72,
            'min_days' => 1,
            'max_days' => 60,
            'status' => 'available',
            'gallery_images' => $tooMany,
        ])->assertSessionHasErrors('gallery_images');
    }

    public function test_deleting_listing_removes_cover_and_gallery_files(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->post(route('admin.inventory.store', ['category' => 'rooms']), [
            'room_name' => 'Temp Delete Room',
            'room_type' => 'Regular',
            'capacity' => 2,
            'daily_rate' => 1500,
            'min_hours' => 1,
            'max_hours' => 72,
            'min_days' => 1,
            'max_days' => 60,
            'status' => 'available',
            'image' => $this->fakePng('cover.png'),
            'gallery_images' => [
                $this->fakePng('inside.png'),
            ],
        ])->assertRedirect();

        $room = DB::table('rooms')->where('room_name', 'Temp Delete Room')->first();
        $allImages = ResortInventory::allImages($room);
        $this->trackUploads($allImages);
        $this->assertCount(2, $allImages);

        $this->actingAs($admin)
            ->delete(route('admin.inventory.destroy', ['category' => 'rooms', 'item' => $room->id]))
            ->assertRedirect();

        foreach ($allImages as $imgPath) {
            $this->assertFileDoesNotExist(public_path($imgPath));
        }
    }

    private function createAdmin(): User
    {
        $user = User::factory()->create();
        DB::table('users')->where('id', $user->id)->update(['role' => 'admin']);

        return $user->fresh();
    }

    private function fakePng(string $name): UploadedFile
    {
        // Minimal valid 1x1 transparent PNG binary
        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
            true
        );

        return UploadedFile::fake()->createWithContent($name, (string) $png);
    }

    /**
     * @param  array<int, string>  $paths
     */
    private function trackUploads(array $paths): void
    {
        foreach ($paths as $path) {
            if (\is_string($path) && $path !== '') {
                $this->createdUploadPaths[] = $path;
            }
        }
    }
}
