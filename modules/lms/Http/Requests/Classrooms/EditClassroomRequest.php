<?php

namespace Modules\LMS\Http\Requests\Classrooms;

use Illuminate\Foundation\Http\FormRequest;
use Modules\LMS\Models\Classroom;

class EditClassroomRequest extends FormRequest
{
    public function authorize(): bool
    {
        $classroom = $this->route('classroom');

        return $classroom instanceof Classroom
            && ($this->user()?->can('update', $classroom) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
