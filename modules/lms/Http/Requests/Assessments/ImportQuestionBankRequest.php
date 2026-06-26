<?php

namespace Modules\LMS\Http\Requests\Assessments;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Enums\Permission;

class ImportQuestionBankRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(Permission::LmsContentCreate->value) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
            'confirm_import' => ['accepted'],
        ];
    }
}
