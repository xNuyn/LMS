<?php

namespace Modules\LMS\Http\Requests\Assessments;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Core\Enums\Permission;

class CompareQuestionVersionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(Permission::LmsContentView->value) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'uuid', Rule::exists('lms_question_versions', 'id')],
            'to' => ['nullable', 'uuid', Rule::exists('lms_question_versions', 'id')],
        ];
    }
}
