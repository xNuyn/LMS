<?php

namespace Modules\LMS\Http\Requests\ClassroomCurriculum;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modules\Core\Support\CompanyContext;
use Modules\LMS\Enums\CourseRevisionStatus;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomCourse;
use Modules\LMS\Models\CourseRevision;

class UpgradeClassroomCurriculumRequest extends FormRequest
{
    public function authorize(): bool
    {
        $classroom = $this->route('classroom');
        $curriculum = $this->route('curriculum');

        return $classroom instanceof Classroom
            && $curriculum instanceof ClassroomCourse
            && $curriculum->classroom_id === $classroom->id
            && ($this->user()?->can('update', $curriculum) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'course_revision_id' => [
                'required',
                'uuid',
                Rule::exists('lms_course_revisions', 'id')
                    ->where(fn ($query) => $query->where('company_id', app(CompanyContext::class)->id())),
            ],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $curriculum = $this->route('curriculum');
                $target = CourseRevision::query()->find($this->input('course_revision_id'));

                if (! $curriculum instanceof ClassroomCourse || ! $target instanceof CourseRevision) {
                    $validator->errors()->add('course_revision_id', 'Select an active published course revision.');

                    return;
                }

                $currentRevisionNo = $this->currentRevisionNo($curriculum);

                if ($target->course_id !== $curriculum->course_id) {
                    $validator->errors()->add('course_revision_id', 'The selected revision belongs to a different course.');
                }

                if ($target->getAttribute('status') !== CourseRevisionStatus::Active) {
                    $validator->errors()->add('course_revision_id', 'Select an active published course revision.');
                }

                if ($target->revision_no <= $currentRevisionNo) {
                    $validator->errors()->add('course_revision_id', 'Select a newer course revision.');
                }
            },
        ];
    }

    private function currentRevisionNo(ClassroomCourse $curriculum): int
    {
        $revisionNo = CourseRevision::query()
            ->whereKey($curriculum->course_revision_id)
            ->value('revision_no');

        return is_numeric($revisionNo)
            ? (int) $revisionNo
            : (int) data_get($curriculum->course_snapshot_json, 'revision.revision_no', 0);
    }
}
