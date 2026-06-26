<?php

namespace Modules\LMS\Http\Requests\Assessments;

use Illuminate\Foundation\Http\FormRequest;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\QuizSection;

class UpdateQuizSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $quiz = $this->route('quiz');
        $section = $this->route('section');

        return $quiz instanceof Quiz
            && $section instanceof QuizSection
            && $section->quiz_id === $quiz->id
            && ($this->user()?->can('update', $quiz) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
        ];
    }
}
