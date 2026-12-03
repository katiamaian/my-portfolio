<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CustomerProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('customer.profile.edit', [
            'user' => $request->user(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user = $request->user();
        $oldPhotoPath = $user->profile_photo_path;
        $changes = [
            'name' => trim($validated['name']),
            'phone' => trim($validated['phone'] ?? '') ?: null,
        ];

        if ($request->hasFile('profile_photo')) {
            $photoPath = $request->file('profile_photo')->store('profile-photos/'.$user->getKey(), 'public');

            if (! \is_string($photoPath)) {
                throw new \RuntimeException('The profile photo could not be stored.');
            }

            $changes['profile_photo_path'] = $photoPath;
        }

        $user->fill($changes)->saveOrFail();

        if (isset($photoPath) && \is_string($oldPhotoPath) && $oldPhotoPath !== '' && $oldPhotoPath !== $photoPath) {
            $disk = Storage::disk('public');

            if ($disk->exists($oldPhotoPath) && ! $disk->delete($oldPhotoPath)) {
                throw new \RuntimeException('The previous profile photo could not be removed.');
            }
        }

        return redirect()
            ->route('profile.edit')
            ->with('status', 'Your profile has been updated.');
    }
}
