<?php

namespace Modules\LMS\Http\Requests\Courses;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Core\Support\CompanyContext;
use Modules\LMS\Models\Course;

class UpdateCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $course = $this->route('course');

        return $course instanceof Course
            && ($this->user()?->can('update', $course) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $course = $this->route('course');
        $companyId = app(CompanyContext::class)->id();

        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                'alpha_dash:ascii',
                Rule::unique('lms_courses', 'slug')
                    ->where(fn ($query) => $query->where('company_id', $companyId))
                    ->ignore($course instanceof Course ? $course->id : null),
            ],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'language' => ['nullable', 'string', 'max:20'],
            'difficulty' => ['nullable', 'string', 'max:50'],
            'estimated_duration_minutes' => ['nullable', 'integer', 'min:1'],
            'cover_media_id' => [
                'nullable',
                'uuid',
                Rule::exists('lms_media_assets', 'id')
                    ->where(fn ($query) => $query->where('company_id', $companyId)),
            ],
            'cover_image' => ['nullable', 'file', 'image', 'max:5120', 'mimes:jpg,jpeg,png,gif,webp'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => str((string) $this->input('slug', $this->input('title')))->slug()->toString(),
        ]);
    }
}
