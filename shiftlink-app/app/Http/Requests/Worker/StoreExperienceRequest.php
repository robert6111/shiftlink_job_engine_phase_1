<?php

namespace App\Http\Requests\Worker;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExperienceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isWorker() ?? false;
    }

    public function rules(): array
    {
        return [
            'role_title' => ['required', 'string', 'max:160'],
            'organisation' => ['nullable', 'string', 'max:160'],
            'work_category_id' => ['nullable', Rule::exists('work_categories', 'id')->where('is_active', true)],
            'started_on' => ['required', 'date', 'before_or_equal:today'],
            'is_current' => ['nullable', 'boolean'],
            'ended_on' => ['nullable', 'required_without:is_current', 'date', 'after_or_equal:started_on', 'before_or_equal:today'],
            'summary' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'role_title' => 'role',
            'work_category_id' => 'category',
            'started_on' => 'start date',
            'ended_on' => 'end date',
        ];
    }

    public function messages(): array
    {
        return [
            'ended_on.required_without' => 'Add an end date, or tick that this is your current role.',
        ];
    }
}
