<?php

namespace Modules\LMS\Services\Dashboard;

use Modules\Core\Support\CompanyContext;
use Modules\LMS\Enums\AssignmentStatus;
use Modules\LMS\Enums\ClassroomStatus;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Enums\SubmissionStatus;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\FlashcardDeck;
use Modules\LMS\Models\LmsModel;
use Modules\LMS\Models\MediaAsset;
use Modules\LMS\Models\QuestionBankQuestion;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\Submission;

class DashboardSummaryService
{
    public function __construct(private readonly CompanyContext $companyContext) {}

    /**
     * @param  array<string, bool>  $can
     * @return array<string, int>
     */
    public function summary(array $can): array
    {
        return [
            'courses' => $this->allowedCount($can['viewCourses'], Course::class),
            'publishedCourses' => $this->allowedCount($can['viewCourses'], Course::class, 'status', ContentStatus::Published->value),
            'classrooms' => $this->allowedCount($can['viewClassrooms'], Classroom::class),
            'activeClassrooms' => $this->allowedCount($can['viewClassrooms'], Classroom::class, 'status', ClassroomStatus::Active->value),
            'assignments' => $this->assignmentsCount($can),
            'openAssignments' => $this->assignmentsCount($can, AssignmentStatus::Published->value),
            'overdueAssignments' => $this->overdueAssignmentsCount($can),
            'quizzes' => $this->allowedCount($can['viewQuizzes'], Quiz::class),
            'questionBank' => $this->allowedCount($can['viewQuestionBank'], QuestionBankQuestion::class),
            'flashcardDecks' => $this->allowedCount($can['viewFlashcards'], FlashcardDeck::class),
            'mediaAssets' => $this->allowedCount($can['viewMedia'], MediaAsset::class),
            'ungradedSubmissions' => $this->ungradedSubmissionsCount($can),
        ];
    }

    /**
     * @param  class-string<LmsModel>  $model
     */
    private function allowedCount(bool $allowed, string $model, ?string $column = null, ?string $value = null): int
    {
        if (! $allowed) {
            return 0;
        }

        $query = $model::query()->where('company_id', $this->companyId());

        return $column === null ? $query->count() : $query->where($column, $value)->count();
    }

    /**
     * @param  array<string, bool>  $can
     */
    private function assignmentsCount(array $can, ?string $status = null): int
    {
        if (! $can['viewClassrooms'] && ! $can['manageAssignments']) {
            return 0;
        }

        $query = ClassroomAssignment::query()->where('company_id', $this->companyId());

        return $status === null ? $query->count() : $query->where('status', $status)->count();
    }

    /**
     * @param  array<string, bool>  $can
     */
    private function overdueAssignmentsCount(array $can): int
    {
        if (! $can['viewClassrooms'] && ! $can['manageAssignments'] && ! $can['viewTeacherReports']) {
            return 0;
        }

        return ClassroomAssignment::query()
            ->where('company_id', $this->companyId())
            ->where('status', AssignmentStatus::Published->value)
            ->whereNotNull('due_at')
            ->where('due_at', '<', now())
            ->count();
    }

    /**
     * @param  array<string, bool>  $can
     */
    private function ungradedSubmissionsCount(array $can): int
    {
        if (! $can['manageGrades'] && ! $can['viewTeacherReports']) {
            return 0;
        }

        return Submission::query()
            ->where('company_id', $this->companyId())
            ->whereIn('status', [
                SubmissionStatus::Submitted->value,
                SubmissionStatus::Late->value,
                SubmissionStatus::Resubmitted->value,
            ])
            ->count();
    }

    private function companyId(): string
    {
        return $this->companyContext->id() ?? '';
    }
}
