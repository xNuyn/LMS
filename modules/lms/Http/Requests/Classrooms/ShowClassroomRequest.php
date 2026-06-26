<?php

namespace Modules\LMS\Http\Requests\Classrooms;

use Illuminate\Foundation\Http\FormRequest;
use Modules\LMS\Models\Classroom;

class ShowClassroomRequest extends FormRequest
{
    public function authorize(): bool
    {
        $classroom = $this->route('classroom');

        return $classroom instanceof Classroom
            && ($this->user()?->can('view', $classroom) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
