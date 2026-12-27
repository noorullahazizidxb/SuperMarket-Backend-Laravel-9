<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockBatchRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->withoutTrashed()],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'total_cost' => ['required', 'numeric', 'min:0', 'max:999999999999'],
        ];
    }
}
