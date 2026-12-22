<?php

namespace App\Http\Requests\Admin;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use Illuminate\Foundation\Http\FormRequest;

final class SaveUserRequest extends FormRequest
{
    use PasswordValidationRules, ProfileValidationRules;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $user = $this->route('user');
        $rules = $this->profileRules($user?->id);
        if (! $user) {
            $rules['password'] = $this->passwordRules();
        }

        return $rules;
    }
}
