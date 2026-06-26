<?php

namespace Modules\LMS\Services\Classroom;

use BackedEnum;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Modules\Core\Models\User;
use Modules\Core\Services\Audit\AuditLogger;
use Modules\Core\Support\CompanyContext;
use Modules\Core\Support\Date\DateFormatter;
use Modules\LMS\Enums\AssignmentGradeStatus;
use Modules\LMS\Enums\AssignmentSourceType;
use Modules\LMS\Enums\AssignmentStatus;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Enums\QuizAttemptStatus;
use Modules\LMS\Enums\SubmissionStatus;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\ClassroomMember;
use Modules\LMS\Models\MediaAsset;
use Modules\LMS\Models\QuizAttempt;
use Modules\LMS\Models\QuizAttemptAnswer;
use Modules\LMS\Models\Rubric;
use Modules\LMS\Models\RubricCriterion;
use Modules\LMS\Models\Submission;
use Modules\LMS\Models\SubmissionFile;
use Modules\LMS\Models\SubmissionReview;
use Modules\LMS\Services\Student\StudentNotificationTriggerService;

class ClassroomGradebookService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly CompanyContext $companyContext,
        private readonly DateFormatter $dates,
        private readonly StudentNotificationTriggerService $notifications,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function page(Classroom $classroom, array $filters = []): array
    {
        $this->ensureSameCompany($classroom);
        $filters = $this->normalizeGradebookFilters($filters);
        $rows = $this->gradebookRows($classroom);
        $filterOptions = $this->gradebookFilterOptions($rows);
        $scopedRows = $this->filterGradebookRows($rows, $filters, includeTab: false);
        $summary = $this->gradebookSummary($scopedRows);
        $filters['tab'] = $filters['tab'] ?: $this->defaultGradebookTab($summary);
        $filteredRows = $this->filterGradebookRows($scopedRows, $filters, includeTab: true);
        $pagination = $this->paginateGradebookRows($filteredRows, (int) $filters['page'], (int) $filters['per_page']);
        $assignmentIds = collect($rows)
            ->pluck('assignmentId')
            ->filter()
            ->unique()
            ->values()
            ->all();

        return [
            'classroom' => [
                'id' => $classroom->id,
                'name' => $classroom->name,
                'code' => $classroom->code,
                'status' => $this->enumValue($classroom->getAttribute('status')),
                'startsAt' => $this->dates->iso($classroom->starts_at),
                'endsAt' => $this->dates->iso($classroom->ends_at),
                'availability' => $this->classroomAvailability($classroom),
            ],
            'grades' => $pagination['rows'],
            'summary' => $summary,
            'filters' => [
                ...$filters,
                'assignments' => $filterOptions['assignments'],
                'learners' => $filterOptions['learners'],
            ],
            'pagination' => $pagination['meta'],
            'rubrics' => Rubric::query()
                ->with('criteria')
                ->where('company_id', $classroom->company_id)
                ->whereIn('assignment_id', $assignmentIds)
                ->orderBy('title')
                ->get()
                ->map(fn (Rubric $rubric): array => $this->rubricRow($rubric))
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function submissionReviewPage(Classroom $classroom, Submission $submission): array
    {
        $this->ensureSameCompany($classroom);
        abort_unless($submission->classroom_id === $classroom->id, 404);

        $submission->loadMissing([
            'assignment',
            'files.mediaAsset',
            'grade.gradedBy',
            'grade.returnedBy',
            'learner',
            'quizAttempt.course',
            'quizAttempt.lesson',
        ]);

        $grade = $submission->grade;
        $review = $grade instanceof AssignmentGrade
            ? SubmissionReview::query()
                ->with('rubric.criteria')
                ->where('grade_id', $grade->id)
                ->latest('reviewed_at')
                ->first()
            : null;
        $assignment = $submission->assignment;

        return [
            'classroom' => [
                'id' => $classroom->id,
                'name' => $classroom->name,
                'code' => $classroom->code,
                'status' => $this->enumValue($classroom->getAttribute('status')),
            ],
            'assignment' => [
                'id' => $assignment?->id,
                'title' => $assignment?->title,
                'description' => $assignment?->description,
                'dueAt' => $this->dates->iso($assignment?->due_at),
                'maxScore' => $assignment?->max_score,
            ],
            'learner' => [
                'id' => $submission->learner?->id,
                'name' => $submission->learner?->name,
                'email' => $submission->learner?->email,
                'avatarPath' => $submission->learner?->avatar_path,
            ],
            'submission' => $this->submissionReviewRow($submission),
            'history' => $this->submissionHistory($submission),
            'grade' => $grade instanceof AssignmentGrade ? $this->gradeRow($grade) : null,
            'review' => $review instanceof SubmissionReview ? $this->submissionReviewDetail($review) : null,
            'rubrics' => Rubric::query()
                ->with('criteria')
                ->where('company_id', $classroom->company_id)
                ->when($assignment?->id, fn ($query, string $assignmentId) => $query->where('assignment_id', $assignmentId))
                ->orderBy('title')
                ->get()
                ->map(fn (Rubric $rubric): array => $this->rubricRow($rubric))
                ->values()
                ->all(),
            'can' => [
                'returnFeedback' => $grade instanceof AssignmentGrade,
                'requestRevision' => $grade instanceof AssignmentGrade && $submission->quiz_attempt_id === null,
                'saveGrade' => $grade instanceof AssignmentGrade,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function quizReviewPage(Classroom $classroom, AssignmentGrade $grade): array
    {
        $this->ensureSameCompany($classroom);
        abort_unless($grade->classroom_id === $classroom->id, 404);

        $grade->loadMissing(['assignment', 'learner', 'submission', 'quizAttempt.answers']);
        $attempt = $grade->quizAttempt;

        abort_unless($attempt instanceof QuizAttempt, 404);

        return [
            'classroom' => [
                'id' => $classroom->id,
                'name' => $classroom->name,
                'code' => $classroom->code,
                'status' => $this->enumValue($classroom->getAttribute('status')),
            ],
            'grade' => $this->gradeRow($grade),
            'attempt' => [
                'id' => $attempt->id,
                'status' => $this->enumValue($attempt->getAttribute('status')),
                'attemptNo' => $attempt->attempt_no,
                'submittedAt' => $this->dates->iso($attempt->submitted_at),
                'gradedAt' => $this->dates->iso($attempt->graded_at),
                'score' => $attempt->score,
                'maxScore' => $attempt->max_score,
                'passed' => $attempt->passed,
            ],
            'answers' => $attempt->answers
                ->sortBy('display_order')
                ->values()
                ->map(fn (QuizAttemptAnswer $answer): array => $this->quizAnswerRow($answer))
                ->all(),
            'rubrics' => Rubric::query()
                ->with('criteria')
                ->where('company_id', $classroom->company_id)
                ->where('assignment_id', $grade->assignment_id)
                ->orderBy('title')
                ->get()
                ->map(fn (Rubric $rubric): array => $this->rubricRow($rubric))
                ->values()
                ->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(AssignmentGrade $grade, User $grader, array $attributes): AssignmentGrade
    {
        $this->ensureSameCompanyGrade($grade);

        return DB::transaction(function () use ($attributes, $grade, $grader): AssignmentGrade {
            $grade = $this->applyReviewAttributes($grade, $grader, $attributes, AssignmentGradeStatus::Graded);
            $this->syncQuizAttemptGrade($grade);
            $this->notifications->notifyFeedbackAvailable($grade);

            $this->auditGrade('assignment.grade.updated', $grade, $grader);

            return $grade;
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function returnReview(AssignmentGrade $grade, User $grader, array $attributes): AssignmentGrade
    {
        $this->ensureSameCompanyGrade($grade);

        return DB::transaction(function () use ($attributes, $grade, $grader): AssignmentGrade {
            $grade = $this->applyReviewAttributes($grade, $grader, $attributes, AssignmentGradeStatus::Graded);

            return $this->returnFeedback($grade, $grader);
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function requestRevision(AssignmentGrade $grade, User $grader, array $attributes): AssignmentGrade
    {
        $this->ensureSameCompanyGrade($grade);

        return DB::transaction(function () use ($attributes, $grade, $grader): AssignmentGrade {
            $grade = $this->applyReviewAttributes($grade, $grader, $attributes, AssignmentGradeStatus::NeedsRevision);
            $returnedAt = now();

            $grade->update([
                'returned_by' => $grader->id,
                'returned_at' => $returnedAt,
            ]);

            $this->markSubmissionReturned($grade, $returnedAt);

            $grade = $grade->refresh();
            $this->notifications->notifyFeedbackAvailable($grade);
            $this->auditGrade('assignment.grade.revision_requested', $grade, $grader);

            return $grade;
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function scoreFromAttributes(array $attributes): mixed
    {
        if (! isset($attributes['rubric_id'], $attributes['criterion_scores_json']) || ! is_array($attributes['criterion_scores_json'])) {
            return $attributes['score'] ?? null;
        }

        return collect($attributes['criterion_scores_json'])
            ->sum(fn (mixed $score): float => is_array($score) ? (float) ($score['score'] ?? 0) : 0.0);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function syncRubricReview(AssignmentGrade $grade, User $grader, array $attributes, mixed $score): void
    {
        if (! isset($attributes['rubric_id'], $attributes['criterion_scores_json']) || $grade->submission_id === null) {
            return;
        }

        $rubric = Rubric::query()
            ->where('company_id', $grade->company_id)
            ->where('assignment_id', $grade->assignment_id)
            ->whereKey((string) $attributes['rubric_id'])
            ->firstOrFail();
        $criteria = $rubric->criteria()->get()->keyBy('id');
        /** @var array<int, mixed> $criterionScores */
        $criterionScores = $attributes['criterion_scores_json'];
        $scores = collect($criterionScores)
            ->map(function (mixed $scoreRow) use ($criteria): array {
                $scoreRow = is_array($scoreRow) ? $scoreRow : [];
                $criterion = $criteria->get((string) ($scoreRow['criterion_id'] ?? ''));

                abort_unless($criterion instanceof RubricCriterion, 422);
                abort_if((float) ($scoreRow['score'] ?? 0) > (float) $criterion->max_score, 422);

                return [
                    'criterion_id' => $criterion->id,
                    'title' => $criterion->title,
                    'score' => (float) ($scoreRow['score'] ?? 0),
                    'max_score' => (float) $criterion->max_score,
                    'comment' => $scoreRow['comment'] ?? null,
                ];
            })
            ->values()
            ->all();

        SubmissionReview::query()->updateOrCreate(
            ['grade_id' => $grade->id],
            [
                'company_id' => $grade->company_id,
                'submission_id' => $grade->submission_id,
                'rubric_id' => $rubric->getKey(),
                'criterion_scores_json' => $scores,
                'total_score' => $score,
                'review_md' => $attributes['feedback_md'] ?? null,
                'reviewed_by' => $grader->id,
                'reviewed_at' => now(),
            ],
        );
    }

    private function syncQuizAttemptGrade(AssignmentGrade $grade): void
    {
        if ($grade->quiz_attempt_id === null) {
            return;
        }

        $attempt = QuizAttempt::query()->find($grade->quiz_attempt_id);

        if (! $attempt instanceof QuizAttempt) {
            return;
        }

        $attempt->update([
            'score' => $grade->score,
            'max_score' => $grade->max_score,
            'passed' => $grade->passed,
            'status' => QuizAttemptStatus::Graded,
            'graded_at' => $grade->graded_at ?? now(),
        ]);
    }

    private function releaseQuizAttemptScore(AssignmentGrade $grade, CarbonInterface $releasedAt): void
    {
        if ($grade->quiz_attempt_id === null) {
            return;
        }

        QuizAttempt::query()
            ->whereKey($grade->quiz_attempt_id)
            ->update(['score_released_at' => $releasedAt]);
    }

    public function returnFeedback(AssignmentGrade $grade, User $grader): AssignmentGrade
    {
        $this->ensureSameCompanyGrade($grade);
        $returnedAt = now();

        $grade->update([
            'status' => AssignmentGradeStatus::Returned,
            'returned_by' => $grader->id,
            'returned_at' => $returnedAt,
        ]);

        $this->markSubmissionReturned($grade, $returnedAt);

        $grade = $grade->refresh();
        $this->releaseQuizAttemptScore($grade, $returnedAt);
        $this->notifications->notifyFeedbackAvailable($grade);

        $this->auditGrade('assignment.grade.feedback_returned', $grade, $grader);

        return $grade;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function applyReviewAttributes(AssignmentGrade $grade, User $grader, array $attributes, AssignmentGradeStatus $status): AssignmentGrade
    {
        $score = $this->scoreFromAttributes($attributes);
        $maxScore = $attributes['max_score'] ?? $grade->max_score;

        $grade->update([
            'score' => $score,
            'max_score' => $maxScore,
            'feedback_md' => $attributes['feedback_md'] ?? $grade->feedback_md,
            'passed' => $score === null || $maxScore === null ? null : (float) $score >= (float) $maxScore * 0.6,
            'status' => $status,
            'graded_by' => $grader->id,
            'graded_at' => now(),
        ]);

        $grade = $grade->refresh();
        $this->syncRubricReview($grade, $grader, $attributes, $score);

        return $grade;
    }

    private function markSubmissionReturned(AssignmentGrade $grade, CarbonInterface $returnedAt): void
    {
        if ($grade->submission_id === null) {
            return;
        }

        Submission::query()
            ->whereKey($grade->submission_id)
            ->update([
                'status' => SubmissionStatus::Returned,
                'returned_at' => $returnedAt,
            ]);
    }

    private function ensureSameCompany(Classroom $classroom): void
    {
        abort_unless($classroom->company_id === $this->companyContext->id(), 404);
    }

    private function ensureSameCompanyGrade(AssignmentGrade $grade): void
    {
        abort_unless($grade->company_id === $this->companyContext->id(), 404);
    }

    private function enumValue(mixed $value): mixed
    {
        return $value instanceof BackedEnum ? $value->value : $value;
    }

    private function timestamp(mixed $value, int $default): int
    {
        return $value instanceof CarbonInterface ? $value->getTimestamp() : $default;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{assignment_id: string|null, learner_id: string|null, page: int, per_page: int, search: string|null, tab: string|null}
     */
    private function normalizeGradebookFilters(array $filters): array
    {
        $perPage = (int) ($filters['per_page'] ?? 25);

        if (! in_array($perPage, [15, 25, 50, 100], true)) {
            $perPage = 25;
        }

        $search = trim((string) ($filters['search'] ?? ''));

        return [
            'assignment_id' => filled($filters['assignment_id'] ?? null) ? (string) $filters['assignment_id'] : null,
            'learner_id' => filled($filters['learner_id'] ?? null) ? (string) $filters['learner_id'] : null,
            'page' => max(1, (int) ($filters['page'] ?? 1)),
            'per_page' => $perPage,
            'search' => $search === '' ? null : $search,
            'tab' => filled($filters['tab'] ?? null) ? (string) $filters['tab'] : null,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{assignments: array<int, array{id: string, title: string}>, learners: array<int, array{id: string, name: string, email: string|null}>}
     */
    private function gradebookFilterOptions(array $rows): array
    {
        $assignments = collect($rows)
            ->map(fn (array $row): array => [
                'id' => (string) $row['assignmentId'],
                'title' => (string) ($row['assignmentTitle'] ?? ''),
            ])
            ->filter(fn (array $row): bool => $row['id'] !== '' && $row['title'] !== '')
            ->unique('id')
            ->sortBy('title')
            ->values()
            ->all();

        $learners = collect($rows)
            ->map(fn (array $row): array => [
                'id' => (string) $row['learnerId'],
                'name' => (string) ($row['learnerName'] ?? ''),
                'email' => $row['learnerEmail'] === null ? null : (string) $row['learnerEmail'],
            ])
            ->filter(fn (array $row): bool => $row['id'] !== '' && $row['name'] !== '')
            ->unique('id')
            ->sortBy('name')
            ->values()
            ->all();

        return [
            'assignments' => $assignments,
            'learners' => $learners,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array{assignment_id: string|null, learner_id: string|null, page: int, per_page: int, search: string|null, tab: string|null}  $filters
     * @return array<int, array<string, mixed>>
     */
    private function filterGradebookRows(array $rows, array $filters, bool $includeTab): array
    {
        $search = $filters['search'] === null ? null : mb_strtolower($filters['search']);

        return collect($rows)
            ->filter(function (array $row) use ($filters, $includeTab, $search): bool {
                if ($filters['assignment_id'] !== null && $row['assignmentId'] !== $filters['assignment_id']) {
                    return false;
                }

                if ($filters['learner_id'] !== null && $row['learnerId'] !== $filters['learner_id']) {
                    return false;
                }

                if ($search !== null) {
                    $haystack = mb_strtolower(implode(' ', [
                        $row['assignmentTitle'] ?? '',
                        $row['learnerName'] ?? '',
                        $row['learnerEmail'] ?? '',
                    ]));

                    if (! str_contains($haystack, $search)) {
                        return false;
                    }
                }

                if ($includeTab && $filters['tab'] !== null && $filters['tab'] !== 'all' && ! in_array($filters['tab'], $row['tabs'], true)) {
                    return false;
                }

                return true;
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<string, int>  $summary
     */
    private function defaultGradebookTab(array $summary): string
    {
        if (($summary['pendingReview'] ?? 0) > 0) {
            return 'needs_review';
        }

        if (($summary['resubmitted'] ?? 0) > 0) {
            return 'resubmitted';
        }

        if (($summary['needsRevision'] ?? 0) > 0) {
            return 'needs_revision';
        }

        if (($summary['missing'] ?? 0) > 0) {
            return 'missing';
        }

        if (($summary['graded'] ?? 0) > 0) {
            return 'graded';
        }

        return 'all';
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{rows: array<int, array<string, mixed>>, meta: array<string, int|bool|null>}
     */
    private function paginateGradebookRows(array $rows, int $page, int $perPage): array
    {
        $total = count($rows);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $lastPage);
        $offset = ($page - 1) * $perPage;
        $pageRows = array_slice($rows, $offset, $perPage);

        return [
            'rows' => array_values($pageRows),
            'meta' => [
                'from' => $total === 0 ? null : $offset + 1,
                'hasPages' => $lastPage > 1,
                'lastPage' => $lastPage,
                'nextPage' => $page < $lastPage ? $page + 1 : null,
                'page' => $page,
                'perPage' => $perPage,
                'previousPage' => $page > 1 ? $page - 1 : null,
                'to' => $total === 0 ? null : $offset + count($pageRows),
                'total' => $total,
            ],
        ];
    }

    /**
     * @return array{status: string, startsAt: string|null, endsAt: string|null}
     */
    private function classroomAvailability(Classroom $classroom): array
    {
        return [
            'status' => $this->classroomAvailabilityStatus($classroom),
            'startsAt' => $this->dates->iso($classroom->starts_at),
            'endsAt' => $this->dates->iso($classroom->ends_at),
        ];
    }

    private function classroomAvailabilityStatus(Classroom $classroom): string
    {
        $startsAt = $classroom->starts_at;
        if ($startsAt instanceof CarbonInterface && $startsAt->isFuture()) {
            return 'upcoming';
        }

        $endsAt = $classroom->ends_at;
        if ($endsAt instanceof CarbonInterface && $endsAt->isPast()) {
            return 'ended';
        }

        return 'open';
    }

    /**
     * @return array<string, mixed>
     */
    private function gradeRow(AssignmentGrade $grade): array
    {
        $assignment = $grade->assignment;
        $learner = $grade->learner;
        $submission = $grade->submission;

        return [
            'id' => $grade->id,
            'assignmentId' => $grade->assignment_id,
            'assignmentTitle' => $assignment?->title,
            'submissionId' => $grade->submission_id,
            'learnerName' => $learner?->name,
            'learnerEmail' => $learner?->email,
            'submissionStatus' => $this->enumValue($submission?->getAttribute('status')),
            'quizAttemptId' => $grade->quiz_attempt_id,
            'hasQuizAttempt' => $grade->quiz_attempt_id !== null,
            'score' => $grade->score,
            'maxScore' => $grade->max_score,
            'passed' => $grade->passed,
            'status' => $this->enumValue($grade->getAttribute('status')),
            'feedbackMd' => $grade->feedback_md,
            'gradedAt' => $this->dates->iso($grade->graded_at),
            'returnedAt' => $this->dates->iso($grade->returned_at),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function gradebookRows(Classroom $classroom): array
    {
        $grades = AssignmentGrade::query()
            ->with(['assignment', 'learner', 'submission.quizAttempt'])
            ->where('classroom_id', $classroom->id)
            ->latest('updated_at')
            ->get();
        $submissions = Submission::query()
            ->with(['assignment', 'grade', 'quizAttempt'])
            ->withCount('files')
            ->where('classroom_id', $classroom->id)
            ->where('is_current', true)
            ->latest('submitted_at')
            ->get();
        $assignmentIds = collect()
            ->merge($grades->pluck('assignment_id'))
            ->merge($submissions->pluck('assignment_id'))
            ->filter()
            ->unique()
            ->values()
            ->all();
        $learnerIds = collect()
            ->merge($grades->pluck('learner_id'))
            ->merge($submissions->pluck('learner_id'))
            ->merge(ClassroomMember::query()
                ->where('classroom_id', $classroom->id)
                ->where('position_code', ClassroomPosition::Student)
                ->where('status', ClassroomMemberStatus::Active)
                ->pluck('user_id'))
            ->filter()
            ->unique()
            ->values()
            ->all();
        $assignments = ClassroomAssignment::query()
            ->where('classroom_id', $classroom->id)
            ->where(function ($query) use ($assignmentIds): void {
                $query->whereIn('status', [
                    AssignmentStatus::Published,
                    AssignmentStatus::Closed,
                ]);

                if ($assignmentIds !== []) {
                    $query->orWhereIn('id', $assignmentIds);
                }
            })
            ->orderByRaw('due_at is null')
            ->orderBy('due_at')
            ->orderBy('title')
            ->get();
        $learners = User::query()
            ->whereIn('id', $learnerIds)
            ->orderBy('name')
            ->get();

        $submissionsByPair = $submissions->keyBy(fn (Submission $submission): string => $this->gradebookPairKey($submission->assignment_id, $submission->learner_id));
        $gradesByPair = [];

        foreach ($grades as $grade) {
            $key = $this->gradebookPairKey($grade->assignment_id, $grade->learner_id);

            if (! isset($gradesByPair[$key])) {
                $gradesByPair[$key] = $grade;
            }
        }

        $rows = [];

        foreach ($assignments as $assignment) {
            foreach ($learners as $learner) {
                $key = $this->gradebookPairKey($assignment->id, $learner->id);
                $submission = $submissionsByPair->get($key);
                $grade = $submission instanceof Submission && $submission->grade instanceof AssignmentGrade
                    ? $submission->grade
                    : ($gradesByPair[$key] ?? null);

                if (! $submission instanceof Submission && ! $grade instanceof AssignmentGrade && ! $this->shouldRenderEmptyGradebookRow($assignment)) {
                    continue;
                }

                $rows[] = $this->gradebookRow($classroom, $assignment, $learner, $submission, $grade instanceof AssignmentGrade ? $grade : null);
            }
        }

        return collect($rows)
            ->sort(fn (array $first, array $second): int => $this->compareGradebookRows($first, $second))
            ->values()
            ->all();
    }

    private function shouldRenderEmptyGradebookRow(ClassroomAssignment $assignment): bool
    {
        return in_array($this->enumValue($assignment->getAttribute('status')), [
            AssignmentStatus::Published->value,
            AssignmentStatus::Closed->value,
        ], true);
    }

    private function gradebookPairKey(mixed $assignmentId, mixed $learnerId): string
    {
        return $assignmentId.'|'.$learnerId;
    }

    /**
     * @return array<string, mixed>
     */
    private function gradebookRow(Classroom $classroom, ClassroomAssignment $assignment, User $learner, ?Submission $submission, ?AssignmentGrade $grade): array
    {
        $workflowStatus = $this->gradebookWorkflowStatus($assignment, $submission, $grade);
        $target = $this->gradebookTarget($classroom, $assignment, $submission, $grade, $workflowStatus);
        $submittedAt = $submission?->getAttribute('submitted_at');
        $gradeUpdatedAt = $grade?->getAttribute('updated_at');
        $submissionUpdatedAt = $submission?->getAttribute('updated_at');

        return [
            'id' => $grade->id ?? 'missing-'.$assignment->id.'-'.$learner->id,
            'assignmentId' => $assignment->id,
            'assignmentTitle' => $assignment->title,
            'assignmentStatus' => $this->enumValue($assignment->getAttribute('status')),
            'submissionId' => $submission->id ?? $grade->submission_id ?? null,
            'learnerId' => $learner->id,
            'learnerName' => $learner->name,
            'learnerEmail' => $learner->email,
            'submissionStatus' => $this->enumValue($submission?->getAttribute('status')),
            'quizAttemptId' => $submission->quiz_attempt_id ?? $grade->quiz_attempt_id ?? null,
            'hasQuizAttempt' => ($submission->quiz_attempt_id ?? $grade->quiz_attempt_id ?? null) !== null,
            'itemType' => $this->gradebookItemType($assignment, $submission, $grade),
            'score' => $grade->score ?? null,
            'maxScore' => $grade->max_score ?? $assignment->max_score,
            'passed' => $grade->passed ?? null,
            'status' => $grade instanceof AssignmentGrade ? $this->enumValue($grade->getAttribute('status')) : $workflowStatus,
            'workflowStatus' => $workflowStatus,
            'tabs' => $this->gradebookTabs($workflowStatus),
            'feedbackMd' => $grade->feedback_md ?? null,
            'gradedAt' => $this->dates->iso($grade?->graded_at),
            'returnedAt' => $this->dates->iso($grade?->returned_at),
            'submittedAt' => $this->dates->iso($submission?->submitted_at),
            'dueAt' => $this->dates->iso($assignment->due_at),
            'attemptNo' => $submission->attempt_no ?? null,
            'attachmentsCount' => (int) ($submission->files_count ?? 0),
            'cta' => $target['label'],
            'targetUrl' => $target['url'],
            'sortPriority' => $this->gradebookSortPriority($workflowStatus),
            'sortSubmittedAt' => $this->timestamp($submittedAt, PHP_INT_MAX),
            'sortUpdatedAt' => $this->timestamp($gradeUpdatedAt, $this->timestamp($submissionUpdatedAt, 0)),
        ];
    }

    private function gradebookWorkflowStatus(ClassroomAssignment $assignment, ?Submission $submission, ?AssignmentGrade $grade): string
    {
        $gradeStatus = $grade instanceof AssignmentGrade ? $this->enumValue($grade->getAttribute('status')) : null;
        $submissionStatus = $submission instanceof Submission ? $this->enumValue($submission->getAttribute('status')) : null;

        if ($gradeStatus === AssignmentGradeStatus::NeedsRevision->value) {
            return 'needs_revision';
        }

        if ($gradeStatus === AssignmentGradeStatus::Returned->value) {
            return 'returned';
        }

        if ($gradeStatus === AssignmentGradeStatus::Graded->value) {
            return $this->gradebookItemType($assignment, $submission, $grade) === 'quiz'
                ? 'quiz_result_available'
                : 'graded';
        }

        if ($submissionStatus === SubmissionStatus::Resubmitted->value) {
            return 'resubmitted';
        }

        if ($submissionStatus === SubmissionStatus::Late->value) {
            return 'late';
        }

        if ($submissionStatus === SubmissionStatus::Submitted->value) {
            return 'submitted';
        }

        if ($this->enumValue($assignment->getAttribute('status')) === AssignmentStatus::Closed->value) {
            return 'closed';
        }

        $dueAt = $assignment->getAttribute('due_at');

        if ($dueAt instanceof CarbonInterface && $dueAt->isPast()) {
            return 'missing';
        }

        return 'not_started';
    }

    private function gradebookItemType(ClassroomAssignment $assignment, ?Submission $submission, ?AssignmentGrade $grade): string
    {
        if (($submission->quiz_attempt_id ?? $grade->quiz_attempt_id ?? null) !== null) {
            return 'quiz';
        }

        return $this->enumValue($assignment->getAttribute('source_type')) === AssignmentSourceType::Quiz->value ? 'quiz' : 'assignment';
    }

    /**
     * @return list<string>
     */
    private function gradebookTabs(string $workflowStatus): array
    {
        $tabs = ['all'];

        if (in_array($workflowStatus, ['submitted', 'late', 'resubmitted'], true)) {
            $tabs[] = 'needs_review';
        }

        if ($workflowStatus === 'resubmitted') {
            $tabs[] = 'resubmitted';
        }

        if ($workflowStatus === 'needs_revision') {
            $tabs[] = 'needs_revision';
        }

        if (in_array($workflowStatus, ['graded', 'returned', 'quiz_result_available'], true)) {
            $tabs[] = 'graded';
        }

        if ($workflowStatus === 'missing') {
            $tabs[] = 'missing';
        }

        return $tabs;
    }

    /**
     * @return array{label: string, url: string|null}
     */
    private function gradebookTarget(Classroom $classroom, ClassroomAssignment $assignment, ?Submission $submission, ?AssignmentGrade $grade, string $workflowStatus): array
    {
        if (! $submission instanceof Submission) {
            return ['label' => 'no_action', 'url' => null];
        }

        if ($this->gradebookItemType($assignment, $submission, $grade) === 'quiz' && $grade instanceof AssignmentGrade) {
            return [
                'label' => in_array($workflowStatus, ['graded', 'returned', 'quiz_result_available'], true) ? 'view_quiz_result' : 'review_quiz',
                'url' => route('lms.classrooms.gradebook.quiz-review', [$classroom, $grade], false),
            ];
        }

        $label = match ($workflowStatus) {
            'resubmitted' => 'continue_grading',
            'needs_revision', 'returned', 'graded' => 'view_feedback',
            default => 'review_submission',
        };

        return [
            'label' => $label,
            'url' => route('lms.classrooms.gradebook.submissions.show', [$classroom, $submission], false),
        ];
    }

    private function gradebookSortPriority(string $workflowStatus): int
    {
        return match ($workflowStatus) {
            'resubmitted' => 0,
            'submitted', 'late' => 1,
            'needs_revision' => 2,
            'missing' => 3,
            'quiz_result_available', 'graded', 'returned' => 4,
            'not_started' => 5,
            'closed' => 6,
            default => 7,
        };
    }

    /**
     * @param  array<string, mixed>  $first
     * @param  array<string, mixed>  $second
     */
    private function compareGradebookRows(array $first, array $second): int
    {
        $priority = ((int) $first['sortPriority']) <=> ((int) $second['sortPriority']);

        if ($priority !== 0) {
            return $priority;
        }

        if (in_array($first['workflowStatus'], ['graded', 'returned', 'quiz_result_available'], true)) {
            return ((int) $second['sortUpdatedAt']) <=> ((int) $first['sortUpdatedAt']);
        }

        return ((int) $first['sortSubmittedAt']) <=> ((int) $second['sortSubmittedAt']);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<string, int>
     */
    private function gradebookSummary(array $rows): array
    {
        $collection = collect($rows);

        return [
            'pendingReview' => $collection->filter(fn (array $row): bool => in_array('needs_review', $row['tabs'], true))->count(),
            'resubmitted' => $collection->filter(fn (array $row): bool => in_array('resubmitted', $row['tabs'], true))->count(),
            'needsRevision' => $collection->filter(fn (array $row): bool => in_array('needs_revision', $row['tabs'], true))->count(),
            'missing' => $collection->filter(fn (array $row): bool => in_array('missing', $row['tabs'], true))->count(),
            'graded' => $collection->filter(fn (array $row): bool => in_array('graded', $row['tabs'], true))->count(),
            'all' => $collection->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function submissionReviewRow(Submission $submission): array
    {
        return [
            'id' => $submission->id,
            'status' => $this->enumValue($submission->getAttribute('status')),
            'bodyMd' => $submission->body_md,
            'attemptNo' => $submission->attempt_no,
            'isCurrent' => $submission->is_current,
            'submittedAt' => $this->dates->iso($submission->submitted_at),
            'returnedAt' => $this->dates->iso($submission->returned_at),
            'courseTitle' => $submission->quizAttempt?->course?->title,
            'lessonTitle' => $submission->quizAttempt?->lesson?->title,
            'files' => $submission->files
                ->map(fn (SubmissionFile $file): ?array => $this->submissionFileRow($file))
                ->filter()
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function submissionHistory(Submission $submission): array
    {
        return Submission::query()
            ->where('assignment_id', $submission->assignment_id)
            ->where('learner_id', $submission->learner_id)
            ->orderByDesc('attempt_no')
            ->get()
            ->map(fn (Submission $history): array => [
                'id' => $history->id,
                'attemptNo' => $history->attempt_no,
                'status' => $this->enumValue($history->getAttribute('status')),
                'isCurrent' => $history->is_current,
                'submittedAt' => $this->dates->iso($history->submitted_at),
                'returnedAt' => $this->dates->iso($history->returned_at),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function submissionFileRow(SubmissionFile $file): ?array
    {
        $asset = $file->mediaAsset;

        if (! $asset instanceof MediaAsset) {
            return null;
        }

        return [
            'id' => $asset->id,
            'name' => $asset->original_name,
            'mimeType' => $asset->mime_type,
            'size' => $asset->size_bytes,
            'downloadUrl' => route('lms.media.download', $asset, false),
            'previewUrl' => route('lms.media.preview', $asset, false),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function submissionReviewDetail(SubmissionReview $review): array
    {
        return [
            'id' => $review->id,
            'rubricId' => $review->rubric_id,
            'totalScore' => $review->total_score,
            'reviewMd' => $review->review_md,
            'criterionScores' => $review->criterion_scores_json ?? [],
            'reviewedAt' => $this->dates->iso($review->reviewed_at),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function quizAnswerRow(QuizAttemptAnswer $answer): array
    {
        $snapshot = $this->arrayAttribute($answer, 'prompt_snapshot_json') ?? [];

        return [
            'id' => $answer->id,
            'itemId' => $answer->item_id,
            'questionType' => $answer->question_type,
            'prompt' => $snapshot['prompt_md'] ?? null,
            'gradingMethod' => $snapshot['grading_method'] ?? 'auto',
            'answer' => $answer->answer_json,
            'isAnswered' => $answer->is_answered,
            'isCorrect' => $answer->is_correct,
            'score' => $answer->score,
            'maxScore' => $answer->max_score,
            'feedbackMd' => $answer->feedback_md,
            'answeredAt' => $this->dates->iso($answer->answered_at),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function rubricRow(Rubric $rubric): array
    {
        return [
            'id' => $rubric->id,
            'assignmentId' => $rubric->assignment_id,
            'title' => $rubric->title,
            'maxScore' => $rubric->max_score,
            'criteria' => $rubric->criteria->map(fn (RubricCriterion $criterion): array => [
                'id' => $criterion->id,
                'title' => $criterion->title,
                'maxScore' => $criterion->max_score,
                'levels' => $criterion->levels_json ?? [],
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function arrayAttribute(Model $model, string $key): ?array
    {
        $value = $model->getAttribute($key);

        return is_array($value) ? $value : null;
    }

    private function auditGrade(string $event, AssignmentGrade $grade, User $grader): void
    {
        $this->audit->record('lms', $event, [
            'actor_id' => $grader->id,
            'company_id' => $grade->company_id,
            'classroom_id' => $grade->classroom_id,
            'classroom_assignment_id' => $grade->assignment_id,
            'assignment_grade_id' => $grade->id,
            'learner_id' => $grade->learner_id,
            'status' => $this->enumValue($grade->getAttribute('status')),
        ]);
    }
}
