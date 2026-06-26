<?php

namespace Modules\LMS\Http\Requests\Classrooms;

use Illuminate\Foundation\Http\FormRequest;
use Modules\LMS\Models\Classroom;

class TransitionClassroomRequest extends FormRequest
{
    public function authorize(): bool
    {
        $classroom = $this->route('classroom');
        $ability = match (true) {
            $this->routeIs('lms.classrooms.archive') => 'archive',
            $this->routeIs('lms.classrooms.restore') => 'restore',
            default => 'update',
        };

        return $classroom instanceof Classroom
            && ($this->user()?->can($ability, $classroom) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
