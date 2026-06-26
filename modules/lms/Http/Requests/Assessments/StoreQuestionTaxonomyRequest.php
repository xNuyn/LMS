<?php

namespace Modules\LMS\Http\Requests\Assessments;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Core\Enums\Permission;
use Modules\Core\Support\CompanyContext;

class StoreQuestionTaxonomyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(Permission::LmsContentUpdate->value) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $companyId = app(CompanyContext::class)->id();

        return [
            'type' => ['required', Rule::in(['subject', 'level', 'topic'])],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'display_order' => ['nullable', 'integer', 'min:0'],
            'subject_id' => [
                Rule::requiredIf($this->input('type') === 'topic'),
                'nullable',
                'uuid',
                Rule::exists('lms_question_subjects', 'id')->where(fn ($query) => $query->where('company_id', $companyId)),
            ],
        ];
    }
}
