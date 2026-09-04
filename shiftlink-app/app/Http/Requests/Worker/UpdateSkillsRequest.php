<?php

namespace App\Http\Requests\Worker;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSkillsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isWorker() ?? false;
    }

    public function rules(): array
    {
        return [
            'skills' => ['required', 'array', 'min:1', 'max:30'],
            'skills.*' => [Rule::exists('skills', 'id')->where('is_active', true)],
            'skill_years' => ['nullable', 'array'],
            'skill_years.*' => ['nullable', 'integer', 'min:0', 'max:60'],
            'skill_level' => ['nullable', 'array'],
            'skill_level.*' => ['nullable', Rule::in(['beginner', 'intermediate', 'advanced'])],
            'preferred_categories' => ['nullable', 'array', 'max:10'],
            'preferred_categories.*' => [Rule::exists('work_categories', 'id')->where('is_active', true)],
            'preferred_work_types' => ['nullable', 'array', 'max:10'],
            'preferred_work_types.*' => [Rule::exists('work_types', 'id')->where('is_active', true)],
            'minimum_hourly_rate' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'accepts_night_shifts' => ['nullable', 'boolean'],
            'accepts_weekends' => ['nullable', 'boolean'],
            'notice_hours' => ['nullable', 'integer', 'min:0', 'max:168'],
        ];
    }

    public function messages(): array
    {
        return [
            'skills.required' => 'Select at least one skill so employers can be matched to you.',
        ];
    }
}
