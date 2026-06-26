<?php

namespace Modules\LMS\Http\Requests\Media;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modules\Core\Support\CompanyContext;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\Lesson;
use Modules\LMS\Models\MediaAsset;
use Modules\LMS\Models\QuestionBankQuestion;
use Modules\LMS\Models\Quiz;

class MediaAttachRequest extends FormRequest
{
    /** @var list<class-string> */
    private const ATTACHABLE_TYPES = [
        Course::class,
        Lesson::class,
        QuestionBankQuestion::class,
        Quiz::class,
    ];

    public function authorize(): bool
    {
        $asset = $this->route('asset');

        return $asset instanceof MediaAsset
            && ($this->user()?->can('update', $asset) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'attachable_type' => ['required', 'string', Rule::in(self::ATTACHABLE_TYPES)],
            'attachable_id' => ['required', 'uuid'],
            'purpose' => ['nullable', 'string', 'max:100'],
            'display_order' => ['nullable', 'integer', 'min:0'],
            'confirm_attachable_exists' => ['accepted'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $attachableType = $this->input('attachable_type');

                if (! is_string($attachableType) || ! in_array($attachableType, self::ATTACHABLE_TYPES, true)) {
                    return;
                }

                $exists = $attachableType::query()
                    ->where('company_id', app(CompanyContext::class)->id())
                    ->whereKey($this->input('attachable_id'))
                    ->exists();

                if (! $exists) {
                    $validator->errors()->add('attachable_id', 'The selected attachable target is invalid for the current company.');
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'confirm_attachable_exists' => $this->boolean('confirm_attachable_exists'),
        ]);
    }
}
