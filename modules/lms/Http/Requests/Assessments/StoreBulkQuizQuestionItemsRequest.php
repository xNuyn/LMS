<?php

namespace Modules\LMS\Http\Requests\Assessments;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Core\Models\User;
use Modules\Core\Support\CompanyContext;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\QuizQuestionItem;

class StoreBulkQuizQuestionItemsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $quiz = $this->route('quiz');
        $user = $this->user();

        return $quiz instanceof Quiz
            && $user instanceof User
            && $user->can('update', $quiz)
            && $user->can('create', QuizQuestionItem::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $companyId = app(CompanyContext::class)->id();

        return [
            'section_id' => ['nullable', 'uuid', Rule::exists('lms_quiz_sections', 'id')->where(fn ($query) => $query->where('company_id', $companyId))],
            'question_ids' => ['required', 'array', 'min:1', 'max:100'],
            'question_ids.*' => [
                'required',
                'uuid',
                'distinct:strict',
                Rule::exists('lms_question_bank_questions', 'id')
                    ->where(fn ($query) => $query
                        ->where('company_id', $companyId)
                        ->where('status', ContentStatus::Published->value)),
            ],
            'is_required' => ['required', 'boolean'],
            'skip_existing' => ['required', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_required' => $this->boolean('is_required', true),
            'skip_existing' => $this->boolean('skip_existing', true),
        ]);
    }
}
