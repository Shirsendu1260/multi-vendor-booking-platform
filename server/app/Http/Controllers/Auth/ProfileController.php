<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\ChangePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Libraries\ApiResponse;
use App\Services\Auth\ProfileService;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function __construct(private ProfileService $profileService) {
        
    }

    public function getProfile(Request $request) {
        $result = $this->profileService->getProfile();
        return ApiResponse::success($result, __('profile.profile_retrieved'), 200);
    }

    public function updateProfile(UpdateProfileRequest $request) {
        $data = $request->validated();
        $profilePictureFile = $request->hasFile('profile_picture') 
            ? $request->file('profile_picture') 
            : null;

        $result = $this->profileService->updateProfile($data, $profilePictureFile);

        return ApiResponse::success($result, __('profile.profile_updated_success'), 200);
    }

    public function changePassword(ChangePasswordRequest $request) {
        $data = $request->validated();
        $currentPassword = $data['current_password'];
        $newPassword = $data['new_password'];

        $this->profileService->changePassword($currentPassword, $newPassword);

        return ApiResponse::success(null, __('profile.password_changed_success'), 200);
    }
}
