<?php

namespace App\Http\Requests;

use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterWorkerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => Phone::normalise($this->input('phone')),
            'email' => $this->filled('email') ? strtolower(trim($this->input('email'))) : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => [
                'required', 'string', 'max:20',
                Rule::unique('users', 'phone'),
                fn ($attribute, $value, $fail) => Phone::isValidTanzanian($value)
                    ?: $fail('Enter a Tanzanian mobile number, for example 0712 345 678.'),
            ],
            'email' => ['nullable', 'email:rfc', 'max:190', Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'terms' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.unique' => 'An account already uses this phone number. Log in instead.',
            'terms.accepted' => 'Please accept the terms of use to continue.',
        ];
    }
}
