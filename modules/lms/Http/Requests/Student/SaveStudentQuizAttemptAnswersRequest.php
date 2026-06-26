<?php

namespace Modules\LMS\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;
use Modules\LMS\Models\QuizAttempt;

class SaveStudentQuizAttemptAnswersRequest extends FormRequest
{
    public function authorize(): bool
    {
        $attempt = $this->route('attempt');

        return $attempt instanceof QuizAttempt
            && ($this->user()?->can('update', $attempt) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'answers' => ['required', 'array'],
            'save_sequence' => ['required', 'integer', 'min:1'],
        ];
    }
}
