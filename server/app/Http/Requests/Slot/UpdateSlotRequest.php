<?php

namespace App\Http\Requests\Slot;

use App\Models\Slot;
use App\SlotStatusEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSlotRequest extends FormRequest
{
    private bool $startTimeWasProvided = false;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    // If only one time field is sent, fill the other from the existing slot
    // so end_time can still be validated against start_time (and vice versa).
    protected function prepareForValidation(): void {
        $slot = $this->route('slot');

        if(!$slot instanceof Slot) {
            return;
        }

        $this->startTimeWasProvided = $this->has('start_time');

        if($this->has('start_time') || $this->has('end_time')) {
            if(!$this->has('start_time')) {
                $this->merge(['start_time' => $slot->start_time->toDateTimeString()]);
            }

            if(!$this->has('end_time')) {
                $this->merge(['end_time' => $slot->end_time->toDateTimeString()]);
            }
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // For 'after_or_equal:today', 'today' means today at 00:00. If it's currently 15:00, then 10:00 today is after 
        // 00:00, so it would pass even though it's already in the past. For slots, we actually need 'after_or_equal:now'.
        $startTimeRules = 'nullable|date';
        if($this->startTimeWasProvided) {
            $startTimeRules .= '|after_or_equal:now';
        }

        return [
            'start_time' => $startTimeRules,
            'end_time' => 'nullable|date|after:start_time',

            // Vendors may only switch between available and blocked, only the booking flow can set booked.
            'status' => ['nullable', 'required', Rule::in([
                SlotStatusEnum::AVAILABLE->value,
                SlotStatusEnum::BLOCKED->value
            ])]
        ];
    }
}
