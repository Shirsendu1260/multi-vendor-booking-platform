<?php

namespace App\Services\Booking;

use App\BookingStatusEnum;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Slot;
use App\PaymentStatusEnum;
use App\SlotStatusEnum;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class BookingService {
    public static function expireUnpaidBookings(): int {
        $twelveHoursAgo = Carbon::now()->subHours(12);
        $now = Carbon::now();
        $expiredCount = 0;

        // Find pending bookings older than 12 hours with no successful payment.
        // Soft deleted payments are ignored by the relation, so they count as no payment.
        $unpaidBookings = Booking::where('bookings.status', BookingStatusEnum::PENDING->value)
            ->where('bookings.created_at', '<=', $twelveHoursAgo)
            ->whereDoesntHave('payment', function($query) {
                $query->whereIn('status', [
                    PaymentStatusEnum::AUTHORIZED->value,
                    PaymentStatusEnum::CAPTURED->value
                ]);
            })
            ->get();

        // Take one booking at a time, each in its own transaction. If one fails, the others still get done.
        if($unpaidBookings->isNotEmpty()) {
            foreach($unpaidBookings as $booking) {
                DB::beginTransaction();

                try {
                    // Lock rows
                    $lockedService = Service::join('slots', 'slots.fk_service_id', '=', 'services.id')
                        ->where('slots.id', $booking->fk_slot_id)
                        ->lockForUpdate()
                        ->first();
                    $lockedSlot = Slot::where('id', $booking->fk_slot_id)->lockForUpdate()->first();
                    $lockedBooking = Booking::where('id', $booking->id)->lockForUpdate()->first();

                    if($lockedService === null || $lockedSlot === null || $lockedBooking === null) {
                        Log::warning('Unpaid booking expiration skipped: related row missing.', [
                            'booking_id' => $booking->id
                        ]);
                        DB::rollBack();
                        continue;
                    }

                    $lockedPayments = Payment::where('fk_booking_id', $booking->id)->lockForUpdate()->get();

                    // Customer may have just paid before this line, so recheck the three rules.
                    // Always rollback before continue, otherwise the transaction stays open.
                    if($lockedBooking->status !== BookingStatusEnum::PENDING) {
                        DB::rollBack();
                        continue;
                    }
                    else if($lockedBooking->created_at > $twelveHoursAgo) {
                        DB::rollBack();
                        continue;
                    }

                    $hasSuccessfulPayment = false;
                    foreach($lockedPayments as $lockedPayment) {
                        if(in_array($lockedPayment->status, [
                            PaymentStatusEnum::AUTHORIZED,
                            PaymentStatusEnum::CAPTURED
                        ])) {
                            $hasSuccessfulPayment = true;
                            break;
                        }
                    }

                    if($hasSuccessfulPayment) {
                        DB::rollBack();
                        continue;
                    }

                    // Booking stays 'pending'
                    // Now make booking 'cancelled'
                    $lockedBooking->status = BookingStatusEnum::CANCELLED;

                    // Slot becomes 'available', or 'blocked' if its start time has passed.
                    if($lockedSlot->start_time < $now) {
                        $lockedSlot->status = SlotStatusEnum::BLOCKED;
                    }
                    else {
                        $lockedSlot->status = SlotStatusEnum::AVAILABLE;
                    }

                    $lockedBooking->save();
                    $lockedSlot->save();

                    DB::commit();

                    $expiredCount++;
                }
                catch(Throwable $e) {
                    Log::error('Unpaid booking expiration failed: ' . $e->getMessage());
                    DB::rollBack();
                    continue;
                }
            }
        }

        return $expiredCount;
    }
}
