<?php

namespace Modules\LMS\Http\Requests\ClassroomAssignments;

use Illuminate\Foundation\Http\FormRequest;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;

class TransitionClassroomAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $classroom = $this->route('classroom');
        $assignment = $this->route('assignment');
        $ability = match (true) {
            $this->routeIs('lms.classrooms.assignments.publish') => 'publish',
            $this->routeIs('lms.classrooms.assignments.close') => 'close',
            $this->routeIs('lms.classrooms.assignments.reopen') => 'reopen',
            $this->routeIs('lms.classrooms.assignments.archive') => 'archive',
            default => 'update',
        };

        return $classroom instanceof Classroom
            && $assignment instanceof ClassroomAssignment
            && $assignment->classroom_id === $classroom->id
            && ($this->user()?->can($ability, $assignment) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
