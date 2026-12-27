<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LogoRequest extends FormRequest
{
    public function rules(): array
    {
        // SVG is excluded on purpose: it can carry script.
        return ['logo' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024']];
    }
}
