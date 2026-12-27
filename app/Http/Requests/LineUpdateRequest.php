<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LineUpdateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'customer_id' => ['sometimes', 'required', 'integer', 'exists:customers,id'],
            'product_id' => ['sometimes', 'required', 'integer', Rule::exists('products', 'id')->withoutTrashed()],
            'quantity' => ['sometimes', 'required', 'integer', 'min:1', 'max:100000'],
            'unit_price' => ['sometimes', 'required', 'numeric', 'min:0', 'max:999999999'],
        ];
    }
}
