<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Resources\UserResource;
use App\Jobs\Mail\SendPasswordResetOtpMailJob;
use App\Libraries\ApiResponse;
use App\Libraries\TokenHelper;
use App\MediaTypeEnum;
use App\Models\User;
use App\OtpPurposeEnum;
use App\Services\Auth\AuthService;
use App\Services\Media\MediaService;
use App\Services\Otp\OtpService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Throwable;

class AuthController extends Controller
{
    public function __construct(
        private AuthService $authService,
        private MediaService $mediaService,
        private OtpService $otpService
    ) {}

    public function register(RegisterRequest $request)
    {
        $data = $request->validated(); // gives only the validated fields (name, email, password, phone)
        $data['ip_address'] = $request->ip();
        $data['user_agent'] = $request->userAgent();

        // Creating the user, creating the token rows and saving profile-picture media
        // should succeed or fail together. If the upload fails, we roll back the
        // user so they can retry registration with the same email.
        DB::beginTransaction();
        try {
            $result = $this->authService->register($data);
            $user = $result['user'];

            // For uploading profile picture and thumbnail if provided
            if($request->hasFile('profile_picture')) {
                $this->mediaService->upload(
                    $request->file('profile_picture'),
                    $user,
                    MediaTypeEnum::ProfilePicture->value,
                    config('filesystems.profile_picture_path'),
                    config('filesystems.profile_picture_thumbnail_path')
                );
            }

            DB::commit();
        } 
        catch(Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $user = $result['user'];

        // Shape user data
        $result['user'] = new UserResource($user);

        // Get refresh token and unset the tokens array
        $refreshToken = $result['tokens']['refresh_token'];
        unset($result['tokens']['refresh_token']);

        return ApiResponse::success($result, __('auth.register_success'), 201)
            ->withCookie(TokenHelper::refreshTokenCookie($refreshToken));
    }

    public function login(LoginRequest $request) {
        $data = $request->validated();
        $data['ip_address'] = $request->ip();
        $data['user_agent'] = $request->userAgent();

        $result = $this->authService->login($data);

        // Shape user data
        $result['user'] = new UserResource($result['user']);

        // Get refresh token and unset the tokens array
        $refreshToken = $result['tokens']['refresh_token'];
        unset($result['tokens']['refresh_token']);

        return ApiResponse::success($result, __('auth.login_success'), 200)
            ->withCookie(TokenHelper::refreshTokenCookie($refreshToken));
    }

    public function refresh(Request $request) {
        $data['refresh_token'] = $request->cookie('refresh_token');
        $data['ip_address'] = $request->ip();
        $data['user_agent'] = $request->userAgent();

        $result = $this->authService->refresh($data);

        // Shape user data
        $result['user'] = new UserResource($result['user']);

        // Get refresh token and unset the tokens array
        $refreshToken = $result['tokens']['refresh_token'];
        unset($result['tokens']['refresh_token']);

        return ApiResponse::success($result, __('auth.tokens_refreshed'), 200)
            ->withCookie(TokenHelper::refreshTokenCookie($refreshToken));
    }

    public function logout(Request $request) {
        $data['refresh_token'] = $request->cookie('refresh_token');
        $data['access_token'] = $request->bearerToken();

        $this->authService->logout($data);

        return ApiResponse::success(null, __('auth.logout_success'), 200)
            ->withCookie(cookie()->forget('refresh_token'));
    }

    public function activeSessions(Request $request) {
        $user = Auth::user();
        $result = $this->authService->activeSessions($user);
        return ApiResponse::success($result, __('auth.active_sessions_fetched'), 200);
    }

    public function revokeSession(Request $request, string $uuid) {
        $user = Auth::user();
        $this->authService->revokeSession($user, $uuid);
        return ApiResponse::success(null, __('auth.session_revoke_success'), 200);
    }

    public function forgotPassword(ForgotPasswordRequest $request) {
        $data = $request->validated();
        $otp = $this->otpService->requestOtp($data['email'], OtpPurposeEnum::PASSWORD_RESET->value);

        // At this point, email is valid and belongs to our system, so get user data
        $user = User::findByEmail($data['email']);
        if(!$user) {
            throw new ModelNotFoundException(__('auth.user_email_does_not_exist'));
        }

        // Dispatch the mail with the otp
        SendPasswordResetOtpMailJob::dispatch(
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

    public function resetPassword(ResetPasswordRequest $request) {
        $data = $request->validated();

        // verifyOtp() always returns true, or throws
        $this->otpService->verifyOtp($data['email'], OtpPurposeEnum::PASSWORD_RESET->value, $data['otp']);

        // Otp valid, now get user data and reset the password
        $user = User::findByEmail($data['email']);
        if(!$user) {
            throw new ModelNotFoundException(__('auth.user_email_does_not_exist'));
        }
        $this->authService->resetPassword($user, $data['new_password']);

        return ApiResponse::success(null, __('otp.otp_verified_and_password_reset_success'), 200);
    }
}
