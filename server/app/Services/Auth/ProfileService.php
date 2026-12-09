<?php

namespace App\Services\Auth;

use App\MediaTypeEnum;
use App\Models\User;
use App\Services\Media\MediaService;
use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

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
        $userOldProfilePicture = $user->profilePicture;
        
        // Handle profile picture upload if provided
        if($profilePictureFile !== null) {
            $media = $this->mediaService->upload(
                $profilePictureFile,
                $user,
                MediaTypeEnum::ProfilePicture->value,
                config('filesystems.profile_picture_path'),
                config('filesystems.profile_picture_thumbnail_path')
            );

            // As of this point, new profile picture has been uploaded and record is saved in DB
            // So we can safely delete the old one's file and DB record if it exists
            if($userOldProfilePicture) {
                $this->mediaService->delete($userOldProfilePicture);
            }
        }

        // Update user profile data
        $user = User::updateUserData($data, Auth::id());

        if($user === null) {
            throw new Exception(__('profile.update_failed'));
        }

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

    public function changePassword(string $currentPassword, string $newPassword): void {
        $user = User::find(Auth::id());

        // Check if the current password matches the user's old password
        if(!Hash::check($currentPassword, $user->password)) {
            throw new Exception(__('profile.current_password_incorrect'));
        }

        // New password cannot be same as the user's old password
        if(Hash::check($newPassword, $user->password)) {
            throw new Exception(__('profile.same_as_current'));
        }

        $user->password = Hash::make($newPassword);
        $user->save();

        // Revoke all existing refresh tokens for the user to force re-login with the new password
        $this->authService->revokeAllSessions($user);
    }
}