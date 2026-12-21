<?php

namespace App\Models;

use App\MediaTypeEnum;
use App\VendorProfileApprovalStatusEnum;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['fk_vendor_id', 'business_name'])]
class VendorProfile extends Model
{
    use SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // 'is_approved' => 'boolean',
            'approval_status' => VendorProfileApprovalStatusEnum::class,
            'reviewed_at' => 'datetime',
        ];
    }


    // Relationships //

    public function vendor() {
        return $this->belongsTo(User::class, 'fk_vendor_id');
    }

    public function reviewedAdmin() {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function services() {
        return $this->hasMany(Service::class, 'fk_vendor_profile_id');
    }

    public function governmentIdDocument() {
        return $this->morphOne(Media::class, 'model', 'model_type', 'fk_model_id')
            ->where('media.type', MediaTypeEnum::GovernmentIdDocument->value)
            ->latest();
    }


    // Model functions //
    public static function getVendorProfile(int $userId): ?VendorProfile {
        return self::with('governmentIdDocument')
            ->where('fk_vendor_id', $userId)
            ->first();
    }

    public static function ensureVendorProfileApplicationIsPending(int $vendorProfileId): bool {
        return self::where('id', $vendorProfileId)
            ->where('approval_status', VendorProfileApprovalStatusEnum::PENDING->value)
            ->exists();
    }
}
