<?php

namespace App\Http\Requests\Employer;

use App\Enums\DocumentType;
use App\Enums\PayBasis;
use App\Services\Staffing\PermanentWorkDetector;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StaffingRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Route middleware and policies own authorisation.
    }

    public function rules(): array
    {
        $employerId = $this->user()->currentEmployer()?->id;

        return [
            'title' => ['required', 'string', 'max:160'],
            'work_category_id' => ['required', Rule::exists('work_categories', 'id')->where('is_active', true)],
            // Only the six approved flexible work types exist in this table.
            'work_type_id' => ['required', Rule::exists('work_types', 'id')->where('is_active', true)],
            'description' => ['required', 'string', 'min:30', 'max:5000'],
            'location_id' => ['required', Rule::exists('locations', 'id')->where('is_active', true)],
            'employer_branch_id' => [
                'nullable',
                Rule::exists('employer_branches', 'id')->where('employer_id', $employerId),
            ],
            'area' => ['nullable', 'string', 'max:160'],
            'work_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'ends_next_day' => ['nullable', 'boolean'],
            'headcount' => ['required', 'integer', 'min:1', 'max:500'],
            'min_experience_months' => ['nullable', 'integer', 'min:0', 'max:600'],
            // Pay is never accepted without its basis.
            'pay_amount' => ['required', 'integer', 'min:1', 'max:100000000'],
            'pay_basis' => ['required', Rule::enum(PayBasis::class)],
            'instructions' => ['nullable', 'string', 'max:3000'],
            'required_skills' => ['nullable', 'array', 'max:20'],
            'required_skills.*' => [Rule::exists('skills', 'id')->where('is_active', true)],
            'preferred_skills' => ['nullable', 'array', 'max:20'],
            'preferred_skills.*' => [Rule::exists('skills', 'id')->where('is_active', true)],
            'document_requirements' => ['nullable', 'array', 'max:6'],
            'document_requirements.*' => [Rule::enum(DocumentType::class)],
            'other_requirements' => ['nullable', 'array', 'max:10'],
            'other_requirements.*' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return [
            'work_category_id' => 'category',
            'work_type_id' => 'work type',
            'location_id' => 'location',
            'employer_branch_id' => 'branch',
            'work_date' => 'date',
            'start_time' => 'start time',
            'end_time' => 'end time',
            'pay_amount' => 'pay amount',
            'pay_basis' => 'pay basis',
            'min_experience_months' => 'experience requirement',
        ];
    }

    public function messages(): array
    {
        return [
            'pay_basis.required' => 'Choose whether the rate is per hour, per shift or per day. ShiftLink TZ never publishes an amount without its pay basis.',
            'pay_amount.required' => 'Enter the pay amount for this shift.',
            'description.min' => 'Describe the work in at least a couple of sentences so workers know what to expect.',
            'work_date.after_or_equal' => 'The shift date cannot be in the past.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            // A same-day shift must end after it starts unless it runs overnight.
            if (! $this->boolean('ends_next_day')
                && $this->filled('start_time')
                && $this->filled('end_time')
                && $this->input('end_time') <= $this->input('start_time')) {
                $validator->errors()->add(
                    'end_time',
                    'The end time must be after the start time, or tick that the shift ends the next day.'
                );
            }

            // Permanent employment is out of scope.
            $hits = app(PermanentWorkDetector::class)->scan(
                (string) $this->input('title'),
                (string) $this->input('description'),
                (string) $this->input('instructions'),
            );

            if ($hits !== []) {
                $validator->errors()->add('description', app(PermanentWorkDetector::class)->message($hits));
            }
        });
    }

    /** @return array<string,mixed> */
    public function payload(): array
    {
        return $this->validated();
    }
}
