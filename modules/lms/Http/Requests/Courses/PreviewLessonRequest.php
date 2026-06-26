<?php

namespace Modules\LMS\Http\Requests\Courses;

use Illuminate\Foundation\Http\FormRequest;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\Lesson;

class PreviewLessonRequest extends FormRequest
{
    public function authorize(): bool
    {
        $course = $this->route('course');
        $lesson = $this->route('lesson');

        return $course instanceof Course
            && $lesson instanceof Lesson
            && $lesson->course_id === $course->id
            && ($this->user()?->can('view', $lesson) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
