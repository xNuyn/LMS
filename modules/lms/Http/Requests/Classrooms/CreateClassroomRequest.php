<?php

namespace Modules\LMS\Http\Requests\Classrooms;

use Illuminate\Foundation\Http\FormRequest;
use Modules\LMS\Models\Classroom;

class CreateClassroomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Classroom::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
