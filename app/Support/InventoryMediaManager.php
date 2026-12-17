<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

final class InventoryMediaManager
{
    /**
     * Process cover + gallery photo uploads, cover swaps, and removals for a listing.
     *
     * @param  array<string, mixed>  $validated
     * @return array{image: ?string, gallery_images: ?string}
     */
    public static function sync(Request $request, array $validated, ?object $current = null): array
    {
        $maxGallery = ResortInventory::MAX_GALLERY_IMAGES;
        $existingCover = \is_string($current->image ?? null) && trim($current->image) !== ''
            ? trim($current->image)
            : null;
        $existingGallery = ResortInventory::parseGalleryImages($current->gallery_images ?? null);

        $removeGallery = array_map(
            static fn ($path): string => trim((string) $path),
            $validated['remove_gallery_images'] ?? []
        );

        $keptGallery = array_values(array_filter(
            $existingGallery,
            static fn (string $path): bool => ! \in_array($path, $removeGallery, true)
        ));

        $newGalleryFiles = $request->file('gallery_images', []);
        if (! \is_array($newGalleryFiles)) {
            $newGalleryFiles = $newGalleryFiles ? [$newGalleryFiles] : [];
        }
        $newGalleryFiles = array_values(array_filter($newGalleryFiles));

        $coverPath = $request->boolean('remove_image') ? null : $existingCover;

        $makeCover = isset($validated['make_cover_image']) ? trim((string) $validated['make_cover_image']) : '';
        if (! $request->hasFile('image') && $makeCover !== '' && \in_array($makeCover, $keptGallery, true)) {
            $keptGallery = array_values(array_filter(
                $keptGallery,
                static fn (string $path): bool => $path !== $makeCover
            ));
            if ($coverPath !== null && $coverPath !== $makeCover && ! \in_array($coverPath, $keptGallery, true)) {
                array_unshift($keptGallery, $coverPath);
            }
            $coverPath = $makeCover;
        }

        $willPromoteFirstNewToCover = $coverPath === null && ! $request->hasFile('image') && $keptGallery === [] && $newGalleryFiles !== [];
        $projectedGalleryCount = count($keptGallery) + count($newGalleryFiles) - ($willPromoteFirstNewToCover ? 1 : 0);

        if ($projectedGalleryCount > $maxGallery) {
            $remainingSlots = max(0, $maxGallery - count($keptGallery));
            throw ValidationException::withMessages([
                'gallery_images' => $remainingSlots === 0
                    ? 'You already have the maximum of '.$maxGallery.' gallery photos. Remove one before uploading more.'
                    : 'You can add up to '.$remainingSlots.' more gallery '.($remainingSlots === 1 ? 'photo' : 'photos').' (maximum '.$maxGallery.' additional photos per listing).',
            ]);
        }

        if ($request->hasFile('image')) {
            $coverPath = self::storeFile($request->file('image'));
        }

        foreach ($newGalleryFiles as $galleryFile) {
            $keptGallery[] = self::storeFile($galleryFile);
        }

        if ($coverPath === null && $keptGallery !== []) {
            $coverPath = array_shift($keptGallery);
        }

        $keptGallery = array_values(array_filter(
            array_unique($keptGallery),
            static fn (string $path): bool => $path !== '' && $path !== $coverPath
        ));

        $retainedPaths = array_filter(array_merge([$coverPath], $keptGallery));
        $previousPaths = array_filter(array_merge([$existingCover], $existingGallery));
        foreach ($previousPaths as $oldPath) {
            if (! \in_array($oldPath, $retainedPaths, true)) {
                self::deleteFile($oldPath);
            }
        }

        return [
            'image' => $coverPath,
            'gallery_images' => $keptGallery !== [] ? json_encode($keptGallery, JSON_UNESCAPED_UNICODE) : null,
        ];
    }

    public static function deleteAllForListing(object $record): void
    {
        self::deleteFile($record->image ?? null);

        foreach (ResortInventory::parseGalleryImages($record->gallery_images ?? null) as $galleryPath) {
            self::deleteFile($galleryPath);
        }
    }

    private static function storeFile(UploadedFile $file): string
    {
        $uploadDirectory = public_path('uploads');
        if (! is_dir($uploadDirectory) && ! mkdir($uploadDirectory, 0755, true) && ! is_dir($uploadDirectory)) {
            throw new \RuntimeException('The upload directory could not be created.');
        }

        $filename = $file->hashName();
        $file->move($uploadDirectory, $filename);

        return 'uploads/'.$filename;
    }

    public static function deleteFile(?string $path): void
    {
        if (! \is_string($path) || ! str_starts_with($path, 'uploads/')) {
            return;
        }

        $fullPath = public_path($path);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
