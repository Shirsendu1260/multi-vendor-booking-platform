<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\ChangePasswordRequest;
use App\Http\Requests\Profile\EmailVerifyConfirmRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Jobs\Mail\SendEmailVerifyOtpMailJob;
use App\Libraries\ApiResponse;
use App\Models\User;
use App\Models\Media;
use App\OtpPurposeEnum;
use App\Services\Auth\ProfileService;
use App\Services\Otp\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    public function __construct(
        private ProfileService $profileService,
        private OtpService $otpService
    ) {
        
    }

    public function getProfile(Request $request) {
        $user = $this->profileService->getProfile();
        $result = $this->formatUserProfile($user, $user->profilePicture);
        return ApiResponse::success($result, __('profile.profile_retrieved'), 200);
    }

    public function updateProfile(UpdateProfileRequest $request) {
        $data = $request->validated();
        $profilePictureFile = $request->hasFile('profile_picture') 
            ? $request->file('profile_picture') 
            : null;

        $user = $this->profileService->updateProfile($data, $profilePictureFile);
        $result = $this->formatUserProfile($user, $user->profilePicture);

        return ApiResponse::success($result, __('profile.profile_updated_success'), 200);
    }

    private function formatUserProfile(User $user, ?Media $profilePicture): array {
        // Base user fields come from UserResource
        // The profile endpoint adds picture URLs and timestamps on top of them.
        return array_merge((new UserResource($user))->resolve(), [
            'profile_picture_url' => $profilePicture?->cloudinary_original_secure_url,
            'profile_picture_thumbnail_url' => $profilePicture?->cloudinary_thumbnail_secure_url,
            'created_at' => $user->created_at,
            'updated_at' => $user->updated_at
        ]);
    }

    public function changePassword(ChangePasswordRequest $request) {
        $data = $request->validated();
        $currentPassword = $data['current_password'];
        $newPassword = $data['new_password'];

        $this->profileService->changePassword($currentPassword, $newPassword);

        return ApiResponse::success(null, __('profile.password_changed_success'), 200);
    }

    public function verifyEmailRequest(Request $request) {
        $user = User::find(Auth::id());

        if($user->email_verified_at !== null) {
            return ApiResponse::error(null, __('profile.email_already_verified'), 422);
        }

        $otp = $this->otpService->requestOtp($user->email, OtpPurposeEnum::EMAIL_VERIFICATION->value);

        // Dispatch the mail with the otp
        SendEmailVerifyOtpMailJob::dispatch(
            $user->email,
            $otp,
            $user->name,
            config('otp.otp_expiry_minutes')
        );

        return ApiResponse::success(
            null, 
            __('otp.otp_generated_with_expiry', ['x' => config('otp.otp_expiry_minutes')]),
            200
        );
    }

    public function verifyEmailConfirm(EmailVerifyConfirmRequest $request) {
        $data = $request->validated();
        $user = User::find(Auth::id());

        // verifyOtp() always returns true, or throws
        $this->otpService->verifyOtp($user->email, OtpPurposeEnum::EMAIL_VERIFICATION->value, $data['otp']);

        // Otp verified, now mark email verification
        $user->email_verified_at = now();
        $user->save();

        return ApiResponse::success(null, __('otp.otp_verified_and_email_verify_success'), 200);
    }
}
