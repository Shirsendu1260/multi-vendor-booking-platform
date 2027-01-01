<?php

namespace App\Models;

use App\BookingStatusEnum;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['fk_slot_id', 'fk_customer_id', 'amount'])]
class Booking extends Model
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
            'status' => BookingStatusEnum::class,
            'amount' => 'decimal:2',
        ];
    }


    // Relationships //

    public function slot() {
        return $this->belongsTo(Slot::class, 'fk_slot_id');
    }

    public function customer() {
        return $this->belongsTo(User::class, 'fk_customer_id');
    }

    public function payment() {
        return $this->hasOne(Payment::class, 'fk_booking_id');
    }


    // Model functions //

    public static function completePastBookings(): int {
        $now = Carbon::now()->toDateTimeString();

        // Confirmed bookings whose slot already ended become completed.
        // Example: 5 PM to 6 PM, now 6:05 PM -> completed.
        $updatedRows = self::join('slots', 'slots.id', '=', 'bookings.fk_slot_id')
            ->where('bookings.status', BookingStatusEnum::CONFIRMED->value)
            ->where('slots.end_time', '<', $now)
            ->whereNull('slots.deleted_at')
            ->update(['bookings.status' => BookingStatusEnum::COMPLETED->value]);

        return $updatedRows;
    }
}
