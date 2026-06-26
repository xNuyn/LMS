<?php

namespace Modules\LMS\Http\Requests\Assessments;

use Illuminate\Foundation\Http\FormRequest;
use Modules\LMS\Models\QuestionBankQuestion;

class ShowQuestionBankQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $question = $this->route('question');

        return $question instanceof QuestionBankQuestion
            && ($this->user()?->can('view', $question) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
