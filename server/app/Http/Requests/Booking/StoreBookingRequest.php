<?php

namespace App\Http\Requests\Booking;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Soft-deleted slots cannot be booked. The service still rechecks under lock.
            'slot_uuid' => [
                'required',
                'uuid',

                // This sent 'slot_uuid' must exist in the 'slots' table's 'uuid' column and not be soft-deleted.
                Rule::exists('slots', 'uuid')->whereNull('deleted_at')
            ]
        ];
    }
}
