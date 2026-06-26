<?php

namespace Modules\LMS\Http\Requests\Assessments;

use Modules\LMS\Models\QuestionBankQuestion;

class UpdateQuestionBankQuestionRequest extends StoreQuestionBankQuestionRequest
{
    public function authorize(): bool
    {
        $question = $this->route('question');

        return $question instanceof QuestionBankQuestion
            && ($this->user()?->can('update', $question) ?? false);
    }
}
