<?php

namespace Modules\LMS\Http\Requests\Assessments;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Core\Support\CompanyContext;
use Modules\LMS\Models\Quiz;

class DestroyBulkQuizQuestionItemsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $quiz = $this->route('quiz');

        return $quiz instanceof Quiz
            && ($this->user()?->can('update', $quiz) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $companyId = app(CompanyContext::class)->id();
        $quiz = $this->route('quiz');
        $quizId = $quiz instanceof Quiz ? $quiz->id : null;

        return [
            'item_ids' => ['required', 'array', 'min:1', 'max:100'],
            'item_ids.*' => [
                'required',
                'uuid',
                'distinct:strict',
                Rule::exists('lms_quiz_question_items', 'id')
                    ->where(fn ($query) => $query
                        ->where('company_id', $companyId)
                        ->where('quiz_id', $quizId)),
            ],
        ];
    }
}
