<?php

namespace Modules\LMS\Http\Requests\Assessments;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Core\Support\CompanyContext;
use Modules\LMS\Models\Quiz;

class ReorderQuizSectionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $quiz = $this->route('quiz');

        return $quiz instanceof Quiz
            && ($this->user()?->can('update', $quiz) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = app(CompanyContext::class)->id();
        $quiz = $this->route('quiz');
        $quizId = $quiz instanceof Quiz ? $quiz->id : null;

        return [
            'sections' => ['required', 'array', 'min:1'],
            'sections.*.id' => [
                'required',
                'uuid',
                Rule::exists('lms_quiz_sections', 'id')
                    ->where(fn ($query) => $query
                        ->where('company_id', $companyId)
                        ->where('quiz_id', $quizId)),
            ],
            'sections.*.display_order' => ['required', 'integer', 'min:0'],
        ];
    }
}
