<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ProfileService
{
    /**
     * Store a new profile photo and update the user record.
     */
    public function storePhoto(User $user, UploadedFile $file): string
    {
        // Delete previous photo if it exists
        $this->deletePhoto($user);

        $extension = strtolower($file->extension() ?: 'jpg');
        $filename = time() . '_' . uniqid() . '.' . $extension;
        $path = $file->storeAs('profile-photos', $filename, 'public');

        $user->update(['profile_photo' => $path]);

        return $path;
    }

    /**
     * Delete the user's profile photo from storage.
     */
    public function deletePhoto(User $user): void
    {
        if ($user->profile_photo && Storage::disk('public')->exists($user->profile_photo)) {
            Storage::disk('public')->delete($user->profile_photo);
        }

        $user->update(['profile_photo' => null]);
    }

    /**
     * Get the public URL for the user's profile photo.
     */
    public function getPhotoUrl(User $user): string
    {
        return $user->profile_photo_url;
    }
}
