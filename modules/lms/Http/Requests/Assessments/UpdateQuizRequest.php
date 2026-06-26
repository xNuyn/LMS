<?php

namespace Modules\LMS\Http\Requests\Assessments;

use Modules\LMS\Models\Quiz;

class UpdateQuizRequest extends StoreQuizRequest
{
    public function authorize(): bool
    {
        $quiz = $this->route('quiz');

        return $quiz instanceof Quiz
            && ($this->user()?->can('update', $quiz) ?? false);
    }
}
