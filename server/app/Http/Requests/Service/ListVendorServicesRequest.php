<?php

namespace App\Http\Requests\Service;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ListVendorServicesRequest extends FormRequest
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
            'with_trashed' => 'sometimes|boolean|in:1',
            'search' => 'nullable|string|max:255',
            'min_price' => 'nullable|numeric|decimal:0,2|min:0|max:99999999.99',
            'max_price' => 'nullable|numeric|decimal:0,2|min:0|max:99999999.99'
        ];
    }
}
