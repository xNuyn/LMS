<?php

namespace Modules\LMS\Http\Requests\Assessments;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Core\Support\CompanyContext;
use Modules\LMS\Enums\QuestionType;
use Modules\LMS\Models\QuestionBankQuestion;

class StoreQuestionBankQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', QuestionBankQuestion::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $companyId = app(CompanyContext::class)->id();
        $questionType = (string) $this->input('question_type');

        return [
            'subject_id' => ['nullable', 'uuid', Rule::exists('lms_question_subjects', 'id')->where(fn ($query) => $query->where('company_id', $companyId))],
            'level_id' => ['nullable', 'uuid', Rule::exists('lms_question_levels', 'id')->where(fn ($query) => $query->where('company_id', $companyId))],
            'topic_id' => ['nullable', 'uuid', Rule::exists('lms_question_topics', 'id')->where(fn ($query) => $query->where('company_id', $companyId))],
            'parent_question_id' => ['nullable', 'uuid', Rule::exists('lms_question_bank_questions', 'id')->where(fn ($query) => $query->where('company_id', $companyId))],
            'question_type' => ['required', Rule::in(QuestionType::values())],
            'prompt_md' => ['required', 'string'],
            'stimulus_json' => [$questionType === QuestionType::Listening->value ? 'required' : 'nullable', 'array'],
            'stimulus_json.media' => ['nullable', 'array'],
            'stimulus_json.media.*.type' => ['nullable', Rule::in(['image', 'audio', 'video'])],
            'stimulus_json.media.*.source' => ['nullable', Rule::in(['media_asset', 'url'])],
            'stimulus_json.media.*.media_asset_id' => ['nullable', 'uuid', Rule::exists('lms_media_assets', 'id')->where(fn ($query) => $query->where('company_id', $companyId)->whereIn('asset_type', ['image', 'audio', 'video']))],
            'stimulus_json.media.*.url' => ['nullable', 'string', 'max:2048'],
            'stimulus_json.media.*.title' => ['nullable', 'string', 'max:255'],
            'stimulus_json.media.*.caption' => ['nullable', 'string', 'max:1000'],
            'stimulus_json.media.*.alt' => ['nullable', 'string', 'max:255'],
            'stimulus_json.media.*.transcript' => ['nullable', 'string', 'max:5000'],
            'choices_json' => [$this->requiresChoices($questionType) ? 'required' : 'nullable', 'array'],
            'correct_answer_json' => ['nullable', 'array'],
            'answer_schema_json' => ['nullable', 'array'],
            'explanation_md' => ['nullable', 'string'],
            'points' => ['required', 'numeric', 'min:0'],
            'difficulty' => ['nullable', 'string', 'max:50'],
            'grading_method' => ['required', Rule::in(['auto', 'manual', 'mixed'])],
            'metadata_json' => ['nullable', 'array'],
            'visibility' => ['required', Rule::in(['private', 'company', 'organization', 'public'])],
        ];
    }

    private function requiresChoices(string $questionType): bool
    {
        return in_array($questionType, [
            QuestionType::SingleChoice->value,
            QuestionType::MultipleChoice->value,
            QuestionType::TrueFalse->value,
            QuestionType::Matching->value,
            QuestionType::Ordering->value,
            QuestionType::Listening->value,
        ], true);
    }
}
