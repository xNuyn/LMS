<?php

namespace Modules\LMS\Http\Requests\Courses;

use Illuminate\Validation\Rule;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\Lesson;

class UpdateLessonRequest extends StoreLessonRequest
{
    public function authorize(): bool
    {
        $course = $this->route('course');
        $lesson = $this->route('lesson');

        return $course instanceof Course
            && $lesson instanceof Lesson
            && $lesson->course_id === $course->id
            && ($this->user()?->can('update', $lesson) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        $course = $this->route('course');
        $lesson = $this->route('lesson');
        $courseId = $course instanceof Course ? $course->id : null;

        $rules['slug'] = [
            'nullable',
            'string',
            'max:255',
            'alpha_dash:ascii',
            Rule::unique('lms_lessons', 'slug')
                ->where(fn ($query) => $query->where('course_id', $courseId))
                ->ignore($lesson instanceof Lesson ? $lesson->id : null),
        ];

        return $rules;
    }
}
