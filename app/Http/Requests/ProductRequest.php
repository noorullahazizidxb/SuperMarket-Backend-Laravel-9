<?php

namespace App\Http\Requests;

use App\Services\BarcodeService;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:190'],
            'description' => ['required', 'string', 'max:255'],
            'sale_price' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'barcode' => [
                'nullable', 'string', Rule::unique('products')->ignore($this->route('product')),
                function (string $attribute, mixed $value, Closure $fail) {
                    if (! BarcodeService::isValid((string) $value)) {
                        $fail('Enter a valid EAN-8, UPC-A or EAN-13 barcode, including its check digit.');
                    }
                },
            ],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
