<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Libraries\ApiResponse;
use App\Services\Customer\BookingService;

class BookingController extends Controller
{
    public function __construct(private BookingService $bookingService) {}

    public function store(StoreBookingRequest $request) {
        $booking = $this->bookingService->create($request->validated());
        return ApiResponse::success(new BookingResource($booking), __('booking.booking_created'), 201);
    }
}
