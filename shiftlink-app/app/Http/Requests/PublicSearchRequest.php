<?php

namespace App\Http\Requests;

use App\Enums\PayBasis;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PublicSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:120'],
            'location' => ['nullable', 'string', Rule::exists('locations', 'slug')->where('is_active', true)],
            'category' => ['nullable', 'string', Rule::exists('work_categories', 'slug')->where('is_active', true)],
            'work_type' => ['nullable', 'string', Rule::exists('work_types', 'slug')->where('is_active', true)],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'pay_basis' => ['nullable', Rule::enum(PayBasis::class)],
            'pay_min' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'pay_max' => ['nullable', 'integer', 'min:0', 'max:100000000', 'gte:pay_min'],
        ];
    }

    public function messages(): array
    {
        return [
            'date_to.after_or_equal' => 'The end date cannot be before the start date.',
            'pay_max.gte' => 'The maximum pay cannot be lower than the minimum pay.',
        ];
    }

    /** @return array<string,mixed> */
    public function filters(): array
    {
        return array_filter([
            'q' => $this->string('q')->trim()->value() ?: null,
            'location' => $this->input('location') ?: null,
            'category' => $this->input('category') ?: null,
            'work_type' => $this->input('work_type') ?: null,
            'date_from' => $this->input('date_from') ?: null,
            'date_to' => $this->input('date_to') ?: null,
            'pay_basis' => $this->input('pay_basis') ?: null,
            'pay_min' => $this->filled('pay_min') ? $this->integer('pay_min') : null,
            'pay_max' => $this->filled('pay_max') ? $this->integer('pay_max') : null,
        ], fn ($v) => $v !== null);
    }
}
