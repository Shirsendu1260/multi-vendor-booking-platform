<?php

namespace App\Http\Requests\Service;

use App\AvailibilityEnum;
use App\ServiceCategoryEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListPublicServicesRequest extends FormRequest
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
            'search' => 'nullable|string|max:255',
            'category' => ['nullable', Rule::enum(ServiceCategoryEnum::class)],
            'location' => 'nullable|string|max:500',
            'min_price' => 'nullable|numeric|decimal:0,2|min:0|max:99999999.99',
            'max_price' => 'nullable|numeric|decimal:0,2|min:0|max:99999999.99',
            // YYYY-MM-DD, for example 2026-12-31. Past dates are not allowed.
            'date' => 'nullable|date_format:Y-m-d|after_or_equal:today',
            // available = has at least one available slot, unavailable = has none.
            'availability' => ['nullable', Rule::enum(AvailibilityEnum::class)]
        ];
    }
}
