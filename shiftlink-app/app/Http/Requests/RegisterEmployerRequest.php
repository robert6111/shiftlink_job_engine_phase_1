<?php

namespace App\Http\Requests;

use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterEmployerRequest extends FormRequest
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
            'company_name' => ['required', 'string', 'max:160', Rule::unique('employers', 'name')],
            'trading_name' => ['nullable', 'string', 'max:160'],
            'company_size' => ['nullable', 'string', 'max:40'],
            'established_year' => ['nullable', 'integer', 'min:1900', 'max:'.date('Y')],
            'registration_number' => ['required', 'string', 'max:60'],
            'tin' => ['nullable', 'string', 'max:30'],
            'work_category_id' => ['nullable', Rule::exists('work_categories', 'id')->where('is_active', true)],
            'location_id' => ['required', Rule::exists('locations', 'id')->where('is_active', true)],
            'area' => ['nullable', 'string', 'max:160'],
            'address' => ['nullable', 'string', 'max:500'],
            'website' => ['nullable', 'url', 'max:190'],
            'about' => ['nullable', 'string', 'max:2000'],
            'contact_person_name' => ['required', 'string', 'max:120'],
            'contact_person_role' => ['nullable', 'string', 'max:100'],
            'phone' => [
                'required', 'string', 'max:20', Rule::unique('users', 'phone'),
                fn ($attribute, $value, $fail) => Phone::isValidTanzanian($value)
                    ?: $fail('Enter a Tanzanian mobile number, for example 0712 345 678.'),
            ],
            'email' => ['required', 'email:rfc', 'max:190', Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()->symbols()],
            'flexible_work_only' => ['accepted'],
            'terms' => ['accepted'],
        ];
    }

    public function attributes(): array
    {
        return [
            'company_name' => 'company name',
            'work_category_id' => 'industry',
            'location_id' => 'city',
            'contact_person_name' => 'contact person',
        ];
    }

    public function messages(): array
    {
        return [
            'company_name.unique' => 'A company with this name is already registered on ShiftLink TZ.',
            'terms.accepted' => 'Please accept the employer terms to continue.',
            'flexible_work_only.accepted' => 'Please confirm the company will post flexible work only. Permanent vacancies are out of scope on ShiftLink TZ.',
            'registration_number.required' => 'A business registration number is required so ShiftLink TZ can verify the company.',
        ];
    }
}
