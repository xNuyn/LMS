<?php

namespace Modules\LMS\Http\Requests\Courses;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Models\User;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\Lesson;

class CreateLessonRequest extends FormRequest
{
    public function authorize(): bool
    {
        $course = $this->route('course');
        $user = $this->user();

        return $course instanceof Course
            && $user instanceof User
            && $user->can('update', $course)
            && $user->can('create', Lesson::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
