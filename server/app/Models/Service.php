<?php

namespace App\Models;

use App\ServiceCategoryEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

#[Fillable(['fk_vendor_profile_id', 'title', 'description', 'category', 'location', 'price_per_slot'])]
class Service extends Model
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
            'category' => ServiceCategoryEnum::class,
            'price_per_slot' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }


    // Relationships //

    public function vendorProfile() {
        return $this->belongsTo(VendorProfile::class, 'fk_vendor_profile_id');
    }

    public function slots() {
        return $this->hasMany(Slot::class, 'fk_service_id');
    }

    
    // Model functions //
    public static function ensureOwnedService(Service $service, VendorProfile $vendorProfile): void {
        if($service->fk_vendor_profile_id !== $vendorProfile->id) {
            throw new NotFoundHttpException(__('general.not_found'));
        }
    }
}
