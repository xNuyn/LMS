<?php

namespace Modules\LMS\Http\Requests\Assessments;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Modules\LMS\Enums\QuestionType;
use Modules\LMS\Models\Quiz;

class ShowQuizRequest extends FormRequest
{
    public function authorize(): bool
    {
        $quiz = $this->route('quiz');

        return $quiz instanceof Quiz
            && ($this->user()?->can('view', $quiz) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * @return array{q: string, questionType: string, subjectId: string, levelId: string, topicId: string, seriesId: string, page: int, perPage: int}
     */
    public function questionPickerFilters(Quiz $quiz): array
    {
        $questionType = $this->string('picker_question_type')->toString();
        $subjectId = $this->string('picker_subject_id')->toString();
        $levelId = $this->string('picker_level_id')->toString();
        $topicId = $this->string('picker_topic_id')->toString();
        $seriesId = $this->string('picker_series_id')->toString();
        $defaultSeriesId = $this->has('picker_series_id')
            ? 'all'
            : $this->primarySeriesId($quiz);
        $page = $this->integer('picker_page', 1);
        $perPage = $this->integer('picker_per_page', 10);

        return [
            'q' => $this->string('picker_q')->trim()->toString(),
            'questionType' => in_array($questionType, QuestionType::values(), true) ? $questionType : 'all',
            'subjectId' => Str::isUuid($subjectId) ? $subjectId : 'all',
            'levelId' => Str::isUuid($levelId) ? $levelId : 'all',
            'topicId' => Str::isUuid($topicId) ? $topicId : 'all',
            'seriesId' => Str::isUuid($seriesId) ? $seriesId : $defaultSeriesId,
            'page' => max(1, $page),
            'perPage' => in_array($perPage, [10, 20, 30, 40, 50, 100], true) ? $perPage : 10,
        ];
    }

    private function primarySeriesId(Quiz $quiz): string
    {
        $seriesId = $quiz->contentSeries()
            ->wherePivot('is_primary', true)
            ->orderBy('lms_content_series.name')
            ->value('lms_content_series.id');

        return is_string($seriesId) && Str::isUuid($seriesId) ? $seriesId : 'all';
    }
}
