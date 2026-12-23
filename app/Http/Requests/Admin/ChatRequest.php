<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

final class ChatRequest extends FormRequest
{
    public function rules(): array
    {
        return ['thread' => ['nullable', 'uuid', 'prohibits:new'], 'new' => ['boolean'], 'limit' => ['integer', 'min:50', 'max:5000']];
    }
}
