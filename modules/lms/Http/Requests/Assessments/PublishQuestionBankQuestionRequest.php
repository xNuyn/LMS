<?php

namespace Modules\LMS\Http\Requests\Assessments;

use Illuminate\Foundation\Http\FormRequest;
use Modules\LMS\Models\QuestionBankQuestion;

class PublishQuestionBankQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $question = $this->route('question');

        return $question instanceof QuestionBankQuestion
            && ($this->user()?->can('publish', $question) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'confirm_publish' => ['accepted'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'confirm_publish' => $this->boolean('confirm_publish'),
        ]);
    }
}
