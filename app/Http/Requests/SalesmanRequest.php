<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SalesmanRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:190'],
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'phone_numbers' => ['required', 'string', 'max:190'],
        ];
    }
}
