<?php

namespace Modules\LMS\Http\Requests\Assessments;

use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\QuizQuestionItem;

class UpdateQuizQuestionItemRequest extends StoreQuizQuestionItemRequest
{
    public function authorize(): bool
    {
        $quiz = $this->route('quiz');
        $item = $this->route('item');

        return $quiz instanceof Quiz
            && $item instanceof QuizQuestionItem
            && $item->quiz_id === $quiz->id
            && ($this->user()?->can('update', $item) ?? false);
    }
}
