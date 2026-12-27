<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SupplierBillRequest extends FormRequest
{
    public function rules(): array
    {
        $header = [
            'bill_number' => ['required', 'string', 'max:100'],
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'salesman_id' => ['required', 'integer', Rule::exists('salesmen', 'id')->where('company_id', $this->integer('company_id'))],
            'account_id' => ['required', 'integer', 'exists:accounts,id'],
            'paid_amount' => ['required', 'numeric', 'min:0', 'max:999999999999'],
        ];

        // Items are only accepted when the bill is first recorded.
        return $this->route('supplier_bill') ? $header : $header + [
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'id')->withoutTrashed()],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'items.*.total_cost' => ['required', 'numeric', 'min:0', 'max:999999999999'],
        ];
    }
}
