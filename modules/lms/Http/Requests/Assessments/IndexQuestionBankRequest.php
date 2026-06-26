<?php

namespace Modules\LMS\Http\Requests\Assessments;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Modules\Core\Enums\Permission;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Enums\QuestionType;

class IndexQuestionBankRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(Permission::LmsContentView->value) ?? false;
    }

    /**
     * @return array{q: string, status: string, questionType: string, subjectId: string, levelId: string, topicId: string, seriesId: string, perPage: int}
     */
    public function filters(): array
    {
        $status = $this->string('status')->toString();
        $questionType = $this->string('question_type')->toString();
        $subjectId = $this->string('subject_id')->toString();
        $levelId = $this->string('level_id')->toString();
        $topicId = $this->string('topic_id')->toString();
        $seriesId = $this->string('series_id')->toString();
        $perPage = $this->integer('per_page', 10);

        return [
            'q' => $this->string('q')->trim()->toString(),
            'status' => in_array($status, ContentStatus::values(), true) ? $status : 'all',
            'questionType' => in_array($questionType, QuestionType::values(), true) ? $questionType : 'all',
            'subjectId' => Str::isUuid($subjectId) ? $subjectId : 'all',
            'levelId' => Str::isUuid($levelId) ? $levelId : 'all',
            'topicId' => Str::isUuid($topicId) ? $topicId : 'all',
            'seriesId' => Str::isUuid($seriesId) ? $seriesId : 'all',
            'perPage' => in_array($perPage, [10, 20, 30, 40, 50, 100], true) ? $perPage : 10,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
