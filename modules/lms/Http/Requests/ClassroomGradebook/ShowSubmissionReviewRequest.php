<?php

namespace Modules\LMS\Http\Requests\ClassroomGradebook;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Support\CompanyContext;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\Submission;

class ShowSubmissionReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        $classroom = $this->route('classroom');
        $submission = $this->route('submission');

        return $classroom instanceof Classroom
            && $submission instanceof Submission
            && $submission->classroom_id === $classroom->id
            && $classroom->company_id === app(CompanyContext::class)->id()
            && ($this->user()?->can('viewAnyForClassroom', [AssignmentGrade::class, $classroom]) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
