<?php

namespace App\Models;

use App\OtpPurposeEnum;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['fk_user_id', 'otp_hash', 'purpose', 'expires_at'])]
class Otp extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array {
        return [
            'purpose' => OtpPurposeEnum::class,
            'attempts' => 'integer',
            'is_consumed' => 'boolean',
            'expires_at' => 'datetime'
        ];
    }


    // Relationships //

    public function user() {
        return $this->belongsTo(User::class, 'fk_user_id');
    }


    // Model functions //

    public static function getLatestIssuedOtpByUser(int $userId, string $purpose): ?Otp {
        return self::where('fk_user_id', $userId)
            ->where('purpose', $purpose)
            ->where('is_consumed', false)
            ->where('expires_at', '>', now())
            ->latest('created_at')
            ->first();
    }

    public static function getLatestIssuedOtpByUserWithLock(int $userId, string $purpose): ?Otp {
        return self::where('fk_user_id', $userId)
            ->where('purpose', $purpose)
            ->where('is_consumed', false)
            ->latest('created_at')
            ->lockForUpdate()
            ->first();
    }

    public static function invalidatePreviousUnconsumedOtps(int $userId, string $purpose) {
        self::where('fk_user_id', $userId)
        ->where('purpose', $purpose)
        ->where('is_consumed', false)
        ->update(['is_consumed' => true]);
    }
}
