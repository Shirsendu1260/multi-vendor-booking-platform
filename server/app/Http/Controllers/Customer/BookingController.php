<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Libraries\ApiResponse;
use App\Models\Booking;
use App\Services\Customer\BookingService;
use App\Services\Customer\PaymentService;

class BookingController extends Controller
{
    public function __construct(
        private BookingService $bookingService, 
        private PaymentService $paymentService
    ) {}

    public function store(StoreBookingRequest $request) {
        $booking = $this->bookingService->create($request->validated());
        return ApiResponse::success(new BookingResource($booking), __('booking.booking_created'), 201);
    }

    public function pay(Booking $booking) {
        $paymentData = $this->paymentService->pay($booking);
        return ApiResponse::success($paymentData, __('booking.payment_initiated'), 200);
    }
}
