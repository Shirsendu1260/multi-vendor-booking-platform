<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

#[Fillable(['fk_user_id', 'token_hash', 'ip_address', 'user_agent', 'expires_at', 'created_at'])]
class RefreshToken extends Model
{
    // Lets the model to stop managing timestamps automatically
    public $timestamps = false;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }


    // Relationships //

    public function user() {
        return $this->belongsTo(User::class, 'fk_user_id');
    }


    // Model functions //

    public static function findRefreshTokenRecordByUserAndToken(int $userId, string $plainRefreshToken) {
        // Get the refresh token record/records from the database for this user
        $activeRefreshTokenRecords = self::where('fk_user_id', $userId)
            ->where('expires_at', '>', now()) // Check if the refresh token is not expired
            ->where('revoked_at', null) // Check if the refresh token is not revoked
            ->get();

        // If no record is found, return null
        if($activeRefreshTokenRecords->isEmpty()) {
            return null;
        }

        // Check if the provided plain refresh token matches any of the hashed tokens in the database
        foreach($activeRefreshTokenRecords as $record) {
            if(Hash::check($plainRefreshToken, $record->token_hash)) {
                return $record;
            }
        }

        return null;
    }

    public static function revokeRefreshToken(int $userId, string $plainRefreshToken): bool {
        // Get the refresh token record from the database for this user and the provided plain refresh token
        $refreshTokenRecord = self::findRefreshTokenRecordByUserAndToken($userId, $plainRefreshToken);

        // If no record is found, return false
        if(!$refreshTokenRecord) {
            return false;
        }

        // Revoke the refresh token by setting the revoked_at timestamp to now
        $refreshTokenRecord->revoked_at = now();
        $refreshTokenRecord->save();

        return true;
    }

    public static function getActiveSessions(int $userId): array {
        return self::where('fk_user_id', $userId)
            ->where('expires_at', '>', now())
            ->where('revoked_at', null)
            ->get(['uuid'])
            ->toArray();
    }

    public static function revokeActiveSession(int $userId, string $refreshTokenId): bool {
        $activeSessionRecord = self::where('fk_user_id', $userId)
            ->where('uuid', $refreshTokenId)
            ->where('expires_at', '>', now())
            ->where('revoked_at', null)
            ->first();

        if(empty($activeSessionRecord)) {
            return false;
        }
        $activeSessionRecord->revoked_at = Carbon::now();
        $updated = $activeSessionRecord->save();

        return $updated;
    }

    public static function revokeAllActiveSessions(int $userId): bool {
        $activeSessionRecords = self::where('fk_user_id', $userId)
            ->where('expires_at', '>', now())
            ->where('revoked_at', null)
            ->get();

        if($activeSessionRecords->isEmpty()) {
            return false;
        }

        // Revoke each active refresh token by setting the revoked_at timestamp to now
        foreach($activeSessionRecords as $record) {
            $record->revoked_at = now();
            $record->save();
        }

        return true;
    }
}
