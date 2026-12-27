<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ThemeRequest extends FormRequest
{
    public function rules(): array
    {
        return ['theme' => ['required', Rule::in(array_keys(config('themes.presets')))]];
    }
}
