<?php

namespace App\Http\Requests\Worker;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isWorker() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => $this->filled('email') ? strtolower(trim($this->input('email'))) : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email:rfc', 'max:190', Rule::unique('users', 'email')->ignore($this->user()->id)],
            'headline' => ['nullable', 'string', 'max:190'],
            'bio' => ['nullable', 'string', 'max:1500'],
            'date_of_birth' => ['nullable', 'date', 'before:'.now()->subYears(16)->toDateString()],
            'gender' => ['nullable', Rule::in(['female', 'male', 'other', 'prefer_not_to_say'])],
            'location_id' => ['required', Rule::exists('locations', 'id')->where('is_active', true)],
            'area' => ['nullable', 'string', 'max:160'],
            'max_travel_km' => ['required', 'integer', 'min:1', 'max:200'],
        ];
    }

    public function attributes(): array
    {
        return [
            'location_id' => 'city',
            'max_travel_km' => 'travel distance',
            'date_of_birth' => 'date of birth',
        ];
    }

    public function messages(): array
    {
        return [
            'date_of_birth.before' => 'Workers must be at least 16 years old.',
        ];
    }
}
