<?php

namespace Modules\LMS\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;
use Modules\LMS\Models\QuizAttempt;

class SubmitStudentQuizAttemptRequest extends FormRequest
{
    public function authorize(): bool
    {
        $attempt = $this->route('attempt');

        return $attempt instanceof QuizAttempt
            && ($this->user()?->can('submit', $attempt) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'time_spent_seconds' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
