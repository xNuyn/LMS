<?php

namespace Modules\LMS\Http\Requests\ClassroomGradebook;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modules\Core\Support\CompanyContext;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\Rubric;

class ReturnSubmissionReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        $classroom = $this->route('classroom');
        $grade = $this->route('grade');

        return $classroom instanceof Classroom
            && $grade instanceof AssignmentGrade
            && $grade->classroom_id === $classroom->id
            && $classroom->company_id === app(CompanyContext::class)->id()
            && ($this->user()?->can('returnFeedback', $grade) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'score' => ['nullable', 'numeric', 'min:0', 'lte:max_score'],
            'max_score' => ['nullable', 'numeric', 'min:0'],
            'feedback_md' => ['nullable', 'string'],
            'rubric_id' => ['nullable', 'uuid', Rule::exists('lms_rubrics', 'id')->where(fn ($query) => $query->where('company_id', app(CompanyContext::class)->id()))],
            'criterion_scores_json' => ['nullable', 'array'],
            'criterion_scores_json.*.criterion_id' => ['required_with:criterion_scores_json', 'uuid'],
            'criterion_scores_json.*.score' => ['required_with:criterion_scores_json', 'numeric', 'min:0'],
            'criterion_scores_json.*.comment' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || ! $this->filled('rubric_id')) {
                    return;
                }

                $grade = $this->route('grade');
                $rubric = Rubric::query()->find($this->input('rubric_id'));

                if (! $grade instanceof AssignmentGrade || ! $rubric instanceof Rubric || $rubric->assignment_id !== $grade->assignment_id) {
                    $validator->errors()->add('rubric_id', 'The selected rubric is not attached to this assignment.');
                }
            },
        ];
    }
}
