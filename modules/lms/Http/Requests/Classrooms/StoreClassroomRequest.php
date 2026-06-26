<?php

namespace Modules\LMS\Http\Requests\Classrooms;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\Core\Support\CompanyContext;
use Modules\LMS\Models\Classroom;

class StoreClassroomRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $code = $this->normalizeCode($this->input('code'));

        if ($code === '') {
            $code = $this->normalizeCode($this->input('name'));
        }

        $this->merge([
            'code' => $code,
        ]);
    }

    public function authorize(): bool
    {
        return $this->user()?->can('create', Classroom::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $companyId = app(CompanyContext::class)->id();

        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:100', Rule::unique('lms_classrooms', 'code')->where(fn ($query) => $query->where('company_id', $companyId))],
            'description' => ['nullable', 'string'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ];
    }

    private function normalizeCode(mixed $value): string
    {
        $code = trim((string) $value);

        if ($code === '') {
            return '';
        }

        $normalized = preg_replace('/[^A-Za-z0-9]+/', '-', Str::ascii($code)) ?? '';

        return Str::upper(trim($normalized, '-'));
    }
}
