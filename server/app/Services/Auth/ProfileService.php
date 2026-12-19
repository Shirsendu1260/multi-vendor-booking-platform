<?php

namespace App\Services\Auth;

use App\MediaTypeEnum;
use App\Models\User;
use App\Services\Media\MediaService;
use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProfileService {
    public function __construct(
        private MediaService $mediaService,
        private AuthService $authService
    ) {

    }

    public function getProfile(): array {
        $user = User::with('profilePicture')->find(Auth::id());

        return [
            'uuid' => $user->uuid,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'profile_picture_url' => $user->profilePicture?->cloudinary_original_secure_url,
            'profile_picture_thumbnail_url' => $user->profilePicture?->cloudinary_thumbnail_secure_url,
            'created_at' => $user->created_at,
            'updated_at' => $user->updated_at,
        ];
    }

    public function updateProfile(array $data, ?UploadedFile $profilePictureFile): array {
        $user = User::with('profilePicture')->find(Auth::id());
        // dd($data, $profilePictureFile);

        // Store the current profile picture before updating it
        // Keep the old picture around until the rest of the update has succeeded.
        // If the user update fails, deleting the old picture early would leave the
        // account with either a broken picture or no picture at all.
        $oldProfilePicture = $user->profilePicture;
        $newProfilePicture = null;

        // Handle profile picture upload if provided
        if($profilePictureFile !== null) {
            $newProfilePicture = $this->mediaService->upload(
                $profilePictureFile,
                $user,
                MediaTypeEnum::ProfilePicture->value,
                config('filesystems.profile_picture_path'),
                config('filesystems.profile_picture_thumbnail_path')
            );
        }

        // Update user profile data
        try {
            $user = User::updateUserData($data, Auth::id());
            if($user === null) {
                throw new Exception(__('profile.update_failed'));
            }
        }
        catch(Throwable $e) {
            // The new picture was uploaded but the account update did not finish.
            // Remove the new media row/file so a failed request does not change
            // the profile picture behind the user's back.
            if($newProfilePicture !== null) {
                $this->mediaService->delete($newProfilePicture);
            }

            throw $e;
        }

        // As of this point, new profile picture has been uploaded and record is saved in DB
        // So we can safely delete the old one's file and DB record if it exists
        // Only delete the old picture after the profile fields are safely saved.
        if($newProfilePicture !== null && $oldProfilePicture !== null) {
            $this->mediaService->delete($oldProfilePicture);
        }

        // Use the newly uploaded picture in this response.
        // If no new picture was uploaded, keep the old one.
        $currentProfilePicture = $oldProfilePicture;
        if($newProfilePicture !== null) {
            $currentProfilePicture = $newProfilePicture;
        }

        return [
            'uuid' => $user->uuid,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'profile_picture_url' => $currentProfilePicture?->cloudinary_original_secure_url,
            'profile_picture_thumbnail_url' => $currentProfilePicture?->cloudinary_thumbnail_secure_url,
            'created_at' => $user->created_at,
            'updated_at' => $user->updated_at,
        ];
    }

    public function changePassword(string $currentPassword, string $newPassword): void {
        $user = User::find(Auth::id());

        // Check if the current password matches the user's old password
        // This is a normal validation error, not a server failure, so return 422 with a field error.
        if(!Hash::check($currentPassword, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => [__('profile.current_password_incorrect')]
            ]);
        }

        // New password cannot be same as the user's old password
        if(Hash::check($newPassword, $user->password)) {
            throw ValidationException::withMessages([
                'new_password' => [__('profile.same_as_current')]
            ]);
        }

        $user->password = Hash::make($newPassword);
        $user->save();

        // Revoke all existing refresh tokens for the user to force re-login with the new password
        // token_version is also increased, so old access tokens stop working immediately.
        $this->authService->revokeAllSessions($user);
    }
}