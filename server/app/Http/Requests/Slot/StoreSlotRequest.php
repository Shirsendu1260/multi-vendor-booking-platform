<?php

namespace App\Http\Requests\Slot;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreSlotRequest extends FormRequest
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
            // For 'after_or_equal:today', 'today' means today at 00:00. If it's currently 15:00, then 10:00 today is after 
            // 00:00, so it would pass even though it's already in the past. For slots, we actually need 'after_or_equal:now'.
            'start_time' => 'required|date|after_or_equal:now',

            // It must be strictly after, not equal, because a slot with equal start/end has zero duration.
            'end_time' => 'required|date|after:start_time'
        ];
    }
}
