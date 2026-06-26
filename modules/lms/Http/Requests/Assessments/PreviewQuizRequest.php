<?php

namespace Modules\LMS\Http\Requests\Assessments;

use Illuminate\Foundation\Http\FormRequest;
use Modules\LMS\Models\Quiz;

class PreviewQuizRequest extends FormRequest
{
    public function authorize(): bool
    {
        $quiz = $this->route('quiz');

        return $quiz instanceof Quiz
            && ($this->user()?->can('view', $quiz) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
