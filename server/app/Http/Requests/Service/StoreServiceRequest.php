<?php

namespace App\Http\Requests\Service;

use App\ServiceCategoryEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreServiceRequest extends FormRequest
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
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'category' => ['required', Rule::enum(ServiceCategoryEnum::class)],
            'location' => 'required|string|max:500',
            'price_per_slot' => 'required|numeric|decimal:0,2|min:0|max:99999999.99'
        ];
    }
}
