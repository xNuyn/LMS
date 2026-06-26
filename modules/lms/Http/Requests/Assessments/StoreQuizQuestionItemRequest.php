<?php

namespace Modules\LMS\Http\Requests\Assessments;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Core\Models\User;
use Modules\Core\Support\CompanyContext;
use Modules\LMS\Enums\QuizQuestionItemType;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\QuizQuestionItem;

class StoreQuizQuestionItemRequest extends FormRequest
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
        $itemType = (string) $this->input('item_type', QuizQuestionItemType::FixedQuestion->value);

        return [
            'section_id' => ['nullable', 'uuid', Rule::exists('lms_quiz_sections', 'id')->where(fn ($query) => $query->where('company_id', $companyId))],
            'item_type' => ['required', Rule::in(QuizQuestionItemType::values())],
            'question_id' => [$itemType === QuizQuestionItemType::FixedQuestion->value ? 'required' : 'nullable', 'uuid', Rule::exists('lms_question_bank_questions', 'id')->where(fn ($query) => $query->where('company_id', $companyId))],
            'question_version_id' => ['nullable', 'uuid', Rule::exists('lms_question_versions', 'id')->where(fn ($query) => $query->where('company_id', $companyId))],
            'pool_filter_json' => [$itemType === QuizQuestionItemType::QuestionPool->value ? 'required' : 'nullable', 'array'],
            'draw_count' => [$itemType === QuizQuestionItemType::QuestionPool->value ? 'required' : 'nullable', 'integer', 'min:1'],
            'display_order' => ['nullable', 'integer', 'min:0'],
            'points' => ['nullable', 'numeric', 'min:0'],
            'is_required' => ['required', 'boolean'],
            'settings_json' => ['nullable', 'array'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_required' => $this->boolean('is_required'),
        ]);
    }
}
