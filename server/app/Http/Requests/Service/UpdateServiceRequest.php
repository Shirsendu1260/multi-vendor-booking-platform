<?php

namespace App\Http\Requests\Service;

use App\ServiceCategoryEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateServiceRequest extends FormRequest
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
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'category' => ['nullable', Rule::enum(ServiceCategoryEnum::class)],
            'location' => 'nullable|string|max:500',
            'price_per_slot' => 'nullable|numeric|decimal:0,2|min:0|max:99999999.99'
        ];
    }
}
