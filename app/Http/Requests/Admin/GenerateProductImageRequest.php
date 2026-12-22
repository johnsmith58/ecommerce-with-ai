<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

final class GenerateProductImageRequest extends FormRequest
{
    /** @return array<string,string> */
    public function rules(): array
    {
        return ['prompt' => 'required|string|max:12000'];
    }
}
