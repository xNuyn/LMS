<?php

namespace Modules\LMS\Http\Requests\Assessments;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\LMS\Enums\QuizType;
use Modules\LMS\Models\Quiz;

class StoreQuizRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Quiz::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'quiz_type' => ['required', Rule::in(QuizType::values())],
            'series_id' => [
                'nullable',
                'uuid',
                Rule::exists('lms_content_series', 'id')->where('company_id', $this->user()?->company_id),
            ],
            'visibility' => ['required', Rule::in(['private', 'company', 'organization', 'public'])],
            'time_limit_minutes' => ['nullable', 'integer', 'min:1'],
            'attempt_limit' => ['nullable', 'integer', 'min:1'],
            'available_from' => ['nullable', 'date'],
            'available_until' => ['nullable', 'date', 'after_or_equal:available_from'],
            'shuffle_questions' => ['required', 'boolean'],
            'shuffle_choices' => ['required', 'boolean'],
            'randomize_sections' => ['required', 'boolean'],
            'pass_score' => ['nullable', 'numeric', 'min:0'],
            'grading_mode' => ['required', Rule::in(['auto', 'manual', 'mixed'])],
            'question_selection_mode' => ['required', Rule::in(['fixed', 'random_pool', 'hybrid'])],
            'question_count' => ['nullable', 'integer', 'min:1'],
            'show_result_policy' => ['required', Rule::in(['after_submit', 'after_close', 'manual_release', 'never'])],
            'review_policy_json' => ['nullable', 'array'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'shuffle_questions' => $this->boolean('shuffle_questions'),
            'shuffle_choices' => $this->boolean('shuffle_choices'),
            'randomize_sections' => $this->boolean('randomize_sections'),
            'question_count' => $this->input('question_selection_mode') === 'fixed'
                ? null
                : $this->input('question_count'),
        ]);
    }
}
