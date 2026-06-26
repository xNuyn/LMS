<?php

namespace Modules\LMS\Http\Requests\Assessments;

use Illuminate\Foundation\Http\FormRequest;
use Modules\LMS\Models\QuestionBankQuestion;

class CreateQuestionBankQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', QuestionBankQuestion::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
