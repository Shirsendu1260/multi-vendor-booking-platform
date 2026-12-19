<?php

namespace App\Services\Otp;

use App\Models\Otp;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\GoneHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Throwable;

class OtpService {
    public function requestOtp(string $userEmail, string $purpose): string {
        // Check if email exists in the DB
        $user = User::findByEmail($userEmail);
        if(!$user) {
            throw new ModelNotFoundException(__('auth.user_email_does_not_exist'));
        }

        DB::beginTransaction();
        try {
            // Lock user row to prevent concurrent OTP requests
            $user = User::where('id', $user->id)->lockForUpdate()->firstOrFail();

            // Example: Two OTP requests (A and B) arrive at the same time for the same user.
            // Request A locks the user's database row (using lockForUpdate()) before checking the cooldown.
            // Request B has to wait until Request A finishes.
            // Request A checks for cooldown, creates an OTP, and saves it to the database.
            // Request B then continues and finds the OTP created by Request A.
            // If the cooldown hasn't expired, Request B is rejected and gets 429 error.
            // This prevents users from requesting multiple OTPs at the same time.

            // Email exists, get the latest unconsumed OTP for this user and purpose
            $latestIssuedOtp = Otp::getLatestIssuedOtpByUser($user->id, $purpose);
            if($latestIssuedOtp) {
                // Also check if it is issued more than X mins ago or not, here X mins is the cooldown timer set in .env
                $latestOtpCooldownExpiresAt = $latestIssuedOtp
                    ->created_at
                    ->copy() // addSeconds() modifies the original instance, so add on a copy
                    ->addSeconds(config('otp.request_otp_cooldown_time_in_seconds'));
                if(now()->lt($latestOtpCooldownExpiresAt)) {
                    $remainingSeconds = (int) ceil(now()->diffInSeconds($latestOtpCooldownExpiresAt));
                    throw new TooManyRequestsHttpException(
                        $remainingSeconds,
                        __('otp.wait_before_requesting_otp', ['x' => $remainingSeconds])
                    );
                }
            }

            // No existing OTP, now generate a secure random integer between 0 and 999999
            $otp = random_int(0, 999999);

            // Pad with leading zeros so it is always 6 digits (e.g., 001234)
            $otp = str_pad(
                (string) $otp, // Input string
                6, // Target length
                '0', // Pad character
                STR_PAD_LEFT // Pad direction, adds 0s to left
            );

            // Invalidate old unconsumed otps
            Otp::invalidatePreviousUnconsumedOtps($user->id, $purpose);

            // Store otp in DB
            Otp::create([
                'fk_user_id' => $user->id,
                'otp_hash' => hash('sha256', $otp),
                'purpose' => $purpose,
                'expires_at' => now()->addMinutes((int) config('otp.otp_expiry_minutes'))
            ]);

            DB::commit();
            return $otp;
        }
        catch(Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function verifyOtp(string $userEmail, string $purpose, string $sentOtp): bool {
        // Check if email exists in the DB
        $user = User::findByEmail($userEmail);
        if(!$user) {
            throw new ModelNotFoundException(__('auth.user_email_does_not_exist'));
        }

        DB::beginTransaction();
        try {
            // Get the otp data
            $latestIssuedOtp = Otp::getLatestIssuedOtpByUserWithLock($user->id, $purpose);

            // Check if it exists
            if(!$latestIssuedOtp) {
                throw ValidationException::withMessages([
                    'otp' => __('otp.invalid'),
                ]);
            }

            // Check if the otp is expired or not
            if(now()->gte($latestIssuedOtp->expires_at)) {
                throw new GoneHttpException(__('otp.expired')); // 410
            }

            // Check if the otp has any verfication attempts left or not
            if($latestIssuedOtp->attempts >= config('otp.max_otp_guess_attempts')) {
                // This otp can never be used again
                $latestIssuedOtp->is_consumed = true;
                $latestIssuedOtp->save();

                DB::commit();
                
                throw new AccessDeniedHttpException(__('otp.max_verification_attempts_reached')); // 403
            }

            // Validate the otp
            $sentOtpHash = hash('sha256', $sentOtp);
            if(!hash_equals($latestIssuedOtp->otp_hash, $sentOtpHash)) {
                // Wrong guess, mark this attempt
                $latestIssuedOtp->increment('attempts');

                // If this was the last allowed guess, consume the OTP right away.
                // Otherwise the code would still be unconsumed after the limit was
                // reached and one extra request would be needed to finally lock it.
                if($latestIssuedOtp->attempts >= config('otp.max_otp_guess_attempts')) {
                    $latestIssuedOtp->is_consumed = true;
                    $latestIssuedOtp->save();

                    DB::commit();

                    throw new AccessDeniedHttpException(__('otp.max_verification_attempts_reached')); // 403
                }

                // Commit so the failed attempt isn't rolled back
                DB::commit();

                throw ValidationException::withMessages([
                    'otp' => __('otp.invalid')
                ]);
            }

            // Now the otp is valid, mark it as consumed
            $latestIssuedOtp->is_consumed = true;
            $latestIssuedOtp->save();

            DB::commit();

            return true;
        } 
        catch(Throwable $e) {
            // Check whether a database transaction is still active (uncommited)
            // If active, roll it back to undo uncommitted database changes
            // If already committed, don't roll back because the changes are permanent
            if(DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            throw $e;
        }
    }
}
