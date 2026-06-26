<?php

namespace Modules\LMS\Services\Teacher;

use BackedEnum;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Modules\Core\Models\User;
use Modules\Core\Support\CompanyContext;
use Modules\Core\Support\Date\DateFormatter;
use Modules\LMS\Enums\AssignmentGradeStatus;
use Modules\LMS\Enums\AssignmentSourceType;
use Modules\LMS\Enums\AssignmentStatus;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Enums\ClassroomStatus;
use Modules\LMS\Enums\SubmissionStatus;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\ClassroomMember;
use Modules\LMS\Models\Progress;
use Modules\LMS\Models\Submission;

class TeacherDashboardService
{
    public function __construct(
        private readonly DateFormatter $dates,
        private readonly CompanyContext $companyContext,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function dashboard(User $teacher): array
    {
        $classrooms = $this->teachingClassrooms($teacher);
        $classroomIds = $this->classroomIds($classrooms);

        return [
            'summary' => $this->summary($classrooms),
            'classes' => $classrooms->map(fn (Classroom $classroom): array => $this->classroomRow($classroom))->values()->all(),
            'learnerProgress' => $this->learnerProgressRows($classroomIds),
            'submissionReport' => $this->submissionReport($classroomIds),
            'ungradedQueue' => $this->ungradedQueue($classroomIds),
            'overdueAssignments' => $this->overdueAssignments($classroomIds),
            'emptyState' => $classrooms->isEmpty(),
            'can' => [
                'viewTeacherDashboard' => $classrooms->isNotEmpty(),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function classes(User $teacher, array $filters = []): array
    {
        $filters = $this->normalizeTeacherClassFilters($filters);
        $rows = $this->teachingClassrooms($teacher)
            ->map(fn (Classroom $classroom): array => $this->teacherClassroomRow($teacher, $classroom))
            ->values();
        $filteredRows = $this->filterTeacherClassroomRows($rows, $filters)->values();

        return [
            'classes' => $filteredRows->all(),
            'filters' => $filters,
            'options' => $this->teacherClassOptions($rows),
            'summary' => $this->teacherClassSummary($filteredRows),
            'allSummary' => $this->teacherClassSummary($rows),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function analytics(User $teacher, Classroom $classroom): array
    {
        $this->assertCanViewClassroom($teacher, $classroom);

        return [
            'classroom' => $this->teacherClassroomRow($teacher, $classroom),
            'summary' => $this->summary(collect([$classroom])),
            'classes' => [$this->teacherClassroomRow($teacher, $classroom)],
            'learnerProgress' => $this->learnerProgressRows([$classroom->id]),
            'submissionReport' => $this->submissionReport([$classroom->id]),
            'ungradedQueue' => $this->ungradedQueue([$classroom->id]),
            'overdueAssignments' => $this->overdueAssignments([$classroom->id]),
            'emptyState' => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function learner(User $teacher, User $learner): array
    {
        $classroomIds = $this->classroomIds($this->teachingClassrooms($teacher));
        $memberClassroomIds = ClassroomMember::query()
            ->where('user_id', $learner->id)
            ->where('status', ClassroomMemberStatus::Active)
            ->whereIn('classroom_id', $classroomIds)
            ->pluck('classroom_id')
            ->map(fn (mixed $classroomId): string => (string) $classroomId)
            ->values()
            ->all();

        abort_unless($memberClassroomIds !== [], 403);

        return [
            'learner' => [
                'id' => $learner->id,
                'name' => $learner->name,
                'email' => $learner->email,
            ],
            'progress' => $this->learnerProgressRows($memberClassroomIds, $learner),
            'feedback' => AssignmentGrade::query()
                ->where('learner_id', $learner->id)
                ->whereIn('classroom_id', $memberClassroomIds)
                ->latest('returned_at')
                ->get()
                ->map(fn (AssignmentGrade $grade): array => $this->gradeRow($grade))
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function ungraded(User $teacher): array
    {
        $classrooms = $this->teachingClassrooms($teacher);
        $classroomIds = $this->classroomIds($classrooms);
        $reviewQueue = $this->reviewQueueRows($classroomIds);

        return [
            'classes' => $classrooms
                ->map(fn (Classroom $classroom): array => $this->classroomRow($classroom))
                ->values()
                ->all(),
            'reviewQueue' => $reviewQueue,
            'summary' => $this->reviewQueueSummary($reviewQueue),
            'ungradedQueue' => $this->ungradedQueue($classroomIds),
            'can' => [
                'viewReviewQueue' => $classroomIds !== [],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function overdue(User $teacher): array
    {
        $classrooms = $this->teachingClassrooms($teacher);

        return [
            'classes' => $classrooms
                ->map(fn (Classroom $classroom): array => $this->classroomRow($classroom))
                ->values()
                ->all(),
            'overdueAssignments' => $this->overdueAssignments($this->classroomIds($classrooms)),
        ];
    }

    private function assertCanViewClassroom(User $teacher, Classroom $classroom): void
    {
        abort_unless(
            ClassroomMember::query()
                ->where('classroom_id', $classroom->id)
                ->where('user_id', $teacher->id)
                ->where('status', ClassroomMemberStatus::Active)
                ->whereIn('position_code', [
                    ClassroomPosition::Teacher,
                    ClassroomPosition::AssistantTeacher,
                    ClassroomPosition::Supervisor,
                ])
                ->exists(),
            403,
        );
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, Classroom>
     */
    private function teachingClassrooms(User $teacher): \Illuminate\Database\Eloquent\Collection
    {
        $companyId = $this->companyContext->id();

        if ($companyId === null) {
            return Classroom::query()->whereKey([])->get();
        }

        $query = Classroom::query()
            ->where('company_id', $companyId)
            ->whereIn(
                'id',
                ClassroomMember::query()
                    ->where('user_id', $teacher->id)
                    ->where('status', ClassroomMemberStatus::Active)
                    ->where('company_id', $companyId)
                    ->whereIn('position_code', [
                        ClassroomPosition::Teacher,
                        ClassroomPosition::AssistantTeacher,
                        ClassroomPosition::Supervisor,
                    ])
                    ->select('classroom_id'),
            );

        return $query->orderBy('name')->get();
    }

    /**
     * @param  Collection<int, Classroom>  $classrooms
     * @return array<int, string>
     */
    private function classroomIds(Collection $classrooms): array
    {
        return $classrooms
            ->pluck('id')
            ->map(fn (mixed $classroomId): string => (string) $classroomId)
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, Classroom>  $classrooms
     * @return array<string, mixed>
     */
    private function summary(Collection $classrooms): array
    {
        $classroomIds = $this->classroomIds($classrooms);
        $learnerCount = ClassroomMember::query()
            ->whereIn('classroom_id', $classroomIds)
            ->where('position_code', ClassroomPosition::Student)
            ->where('status', ClassroomMemberStatus::Active)
            ->distinct('user_id')
            ->count('user_id');
        $completed = (int) Progress::query()->whereIn('classroom_id', $classroomIds)->sum('completed_lessons');
        $total = (int) Progress::query()->whereIn('classroom_id', $classroomIds)->sum('total_lessons');

        return [
            'classroomCount' => $classrooms->count(),
            'learnerCount' => $learnerCount,
            'activeLearnerCount' => Progress::query()
                ->whereIn('classroom_id', $classroomIds)
                ->whereNotNull('last_activity_at')
                ->distinct('user_id')
                ->count('user_id'),
            'completionRate' => $total === 0 ? 0 : round($completed / $total * 100, 2),
            'pendingSubmissionCount' => Submission::query()
                ->whereIn('classroom_id', $classroomIds)
                ->whereIn('status', [SubmissionStatus::Submitted, SubmissionStatus::Late, SubmissionStatus::Resubmitted])
                ->count(),
            'overdueAssignmentCount' => count($this->overdueAssignments($classroomIds)),
            'ungradedSubmissionCount' => count($this->ungradedQueue($classroomIds)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function classroomRow(Classroom $classroom): array
    {
        return [
            'id' => $classroom->id,
            'name' => $classroom->name,
            'code' => $classroom->code,
            'status' => $this->enumValue($classroom->getAttribute('status')),
            'learnerCount' => ClassroomMember::query()
                ->where('classroom_id', $classroom->id)
                ->where('position_code', ClassroomPosition::Student)
                ->where('status', ClassroomMemberStatus::Active)
                ->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function teacherClassroomRow(User $teacher, Classroom $classroom): array
    {
        $classroomId = (string) $classroom->id;
        $progressQuery = Progress::query()->where('classroom_id', $classroomId);
        $completedLessons = (int) (clone $progressQuery)->sum('completed_lessons');
        $totalLessons = (int) (clone $progressQuery)->sum('total_lessons');
        $latestProgress = (clone $progressQuery)->latest('last_activity_at')->first();
        $period = $this->classroomPeriod($classroom);
        $yearKeys = $this->classroomYearKeys($classroom);

        return [
            ...$this->classroomRow($classroom),
            'position' => $this->teacherPosition($teacher, $classroom),
            'period' => $period,
            'startsAt' => $this->dates->iso($classroom->starts_at),
            'endsAt' => $this->dates->iso($classroom->ends_at),
            'yearKeys' => $yearKeys,
            'assignmentCount' => ClassroomAssignment::query()
                ->where('classroom_id', $classroomId)
                ->whereIn('status', [AssignmentStatus::Published, AssignmentStatus::Closed])
                ->count(),
            'activeLearnerCount' => (clone $progressQuery)
                ->whereNotNull('last_activity_at')
                ->distinct('user_id')
                ->count('user_id'),
            'completionRate' => $totalLessons === 0 ? 0 : round($completedLessons / $totalLessons * 100, 2),
            'lastActivityAt' => $this->dates->iso($latestProgress?->last_activity_at),
            'ungradedSubmissionCount' => count($this->ungradedQueue([$classroomId])),
            'overdueAssignmentCount' => count($this->overdueAssignments([$classroomId])),
        ];
    }

    private function teacherPosition(User $teacher, Classroom $classroom): string
    {
        $position = ClassroomMember::query()
            ->where('classroom_id', $classroom->id)
            ->where('user_id', $teacher->id)
            ->where('status', ClassroomMemberStatus::Active)
            ->value('position_code');

        return (string) $this->enumValue($position);
    }

    private function classroomPeriod(Classroom $classroom): string
    {
        $startsAt = $classroom->starts_at;
        $endsAt = $classroom->ends_at;

        if (! $startsAt instanceof CarbonInterface && ! $endsAt instanceof CarbonInterface) {
            return 'undated';
        }

        if ($startsAt instanceof CarbonInterface && $startsAt->isFuture()) {
            return 'upcoming';
        }

        if ($endsAt instanceof CarbonInterface && $endsAt->isPast()) {
            return 'ended';
        }

        return 'current';
    }

    /**
     * @return list<string>
     */
    private function classroomYearKeys(Classroom $classroom): array
    {
        $startsAt = $classroom->starts_at;
        $endsAt = $classroom->ends_at;

        if (! $startsAt instanceof CarbonInterface && ! $endsAt instanceof CarbonInterface) {
            return [];
        }

        $startYear = ($startsAt instanceof CarbonInterface ? $startsAt : $endsAt)->year;
        $endYear = ($endsAt instanceof CarbonInterface ? $endsAt : $startsAt)->year;

        if ($startYear > $endYear) {
            [$startYear, $endYear] = [$endYear, $startYear];
        }

        return collect(range($startYear, $endYear))
            ->map(fn (int $year): string => (string) $year)
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{q: string, status: string, period: string, year: string}
     */
    private function normalizeTeacherClassFilters(array $filters): array
    {
        $status = (string) ($filters['status'] ?? 'all');
        $period = (string) ($filters['period'] ?? 'all');
        $year = (string) ($filters['year'] ?? 'all');

        return [
            'q' => trim((string) ($filters['q'] ?? '')),
            'status' => in_array($status, ClassroomStatus::values(), true) ? $status : 'all',
            'period' => in_array($period, ['current', 'upcoming', 'ended', 'undated'], true) ? $period : 'all',
            'year' => preg_match('/^\d{4}$/', $year) === 1 ? $year : 'all',
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @param  array{q: string, status: string, period: string, year: string}  $filters
     * @return Collection<int, array<string, mixed>>
     */
    private function filterTeacherClassroomRows(Collection $rows, array $filters): Collection
    {
        return $rows->filter(function (array $row) use ($filters): bool {
            if ($filters['status'] !== 'all' && $row['status'] !== $filters['status']) {
                return false;
            }

            if ($filters['period'] !== 'all' && $row['period'] !== $filters['period']) {
                return false;
            }

            if ($filters['year'] !== 'all' && ! in_array($filters['year'], $row['yearKeys'], true)) {
                return false;
            }

            if ($filters['q'] === '') {
                return true;
            }

            $haystack = mb_strtolower(implode(' ', [
                $row['name'],
                $row['code'],
                $row['position'],
            ]));

            return str_contains($haystack, mb_strtolower($filters['q']));
        });
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private function teacherClassOptions(Collection $rows): array
    {
        $years = $rows
            ->flatMap(fn (array $row): array => $row['yearKeys'])
            ->push((string) now()->year)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        return [
            'periods' => ['all', 'current', 'upcoming', 'ended', 'undated'],
            'statuses' => array_merge(['all'], ClassroomStatus::values()),
            'years' => $years,
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private function teacherClassSummary(Collection $rows): array
    {
        $completionRows = $rows->filter(fn (array $row): bool => (int) $row['learnerCount'] > 0);

        return [
            'classroomCount' => $rows->count(),
            'currentCount' => $rows->where('period', 'current')->count(),
            'upcomingCount' => $rows->where('period', 'upcoming')->count(),
            'endedCount' => $rows->where('period', 'ended')->count(),
            'undatedCount' => $rows->where('period', 'undated')->count(),
            'learnerCount' => $rows->sum(fn (array $row): int => (int) $row['learnerCount']),
            'activeLearnerCount' => $rows->sum(fn (array $row): int => (int) $row['activeLearnerCount']),
            'assignmentCount' => $rows->sum(fn (array $row): int => (int) $row['assignmentCount']),
            'ungradedSubmissionCount' => $rows->sum(fn (array $row): int => (int) $row['ungradedSubmissionCount']),
            'overdueAssignmentCount' => $rows->sum(fn (array $row): int => (int) $row['overdueAssignmentCount']),
            'completionRate' => $completionRows->isEmpty()
                ? 0
                : round($completionRows->average(fn (array $row): float => (float) $row['completionRate']), 2),
        ];
    }

    /**
     * @param  array<int, string>  $classroomIds
     * @return array<int, array<string, mixed>>
     */
    private function learnerProgressRows(array $classroomIds, ?User $onlyLearner = null): array
    {
        $query = Progress::query()->whereIn('classroom_id', $classroomIds);

        if ($onlyLearner instanceof User) {
            $query->where('user_id', $onlyLearner->id);
        }

        return $query->latest('last_activity_at')
            ->get()
            ->map(function (Progress $progress): array {
                $learner = User::query()->find($progress->user_id);
                $classroom = Classroom::query()->find($progress->classroom_id);

                return [
                    'id' => $progress->id,
                    'learnerId' => $progress->user_id,
                    'learnerName' => $learner?->name,
                    'classroomId' => $progress->classroom_id,
                    'classroomName' => $classroom?->name,
                    'completedLessons' => $progress->completed_lessons,
                    'totalLessons' => $progress->total_lessons,
                    'completionRate' => (float) $progress->progress_percent,
                    'status' => $this->enumValue($progress->getAttribute('status')),
                    'lastActivityAt' => $this->dates->iso($progress->last_activity_at),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $classroomIds
     * @return array<int, array<string, mixed>>
     */
    private function submissionReport(array $classroomIds): array
    {
        return ClassroomAssignment::query()
            ->whereIn('classroom_id', $classroomIds)
            ->whereIn('status', [AssignmentStatus::Published, AssignmentStatus::Closed])
            ->orderBy('due_at')
            ->get()
            ->map(function (ClassroomAssignment $assignment): array {
                return [
                    'id' => $assignment->id,
                    'title' => $assignment->title,
                    'dueAt' => $this->dates->iso($assignment->due_at),
                    'submittedCount' => Submission::query()
                        ->where('assignment_id', $assignment->id)
                        ->whereIn('status', [SubmissionStatus::Submitted, SubmissionStatus::Late, SubmissionStatus::Resubmitted])
                        ->count(),
                    'gradedCount' => AssignmentGrade::query()
                        ->where('assignment_id', $assignment->id)
                        ->whereIn('status', [AssignmentGradeStatus::Graded, AssignmentGradeStatus::Returned])
                        ->count(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $classroomIds
     * @return array<int, array<string, mixed>>
     */
    private function ungradedQueue(array $classroomIds): array
    {
        return collect($this->reviewQueueRows($classroomIds))
            ->filter(fn (array $row): bool => in_array('to_review', $row['tabs'], true))
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $classroomIds
     * @return array<int, array<string, mixed>>
     */
    private function reviewQueueRows(array $classroomIds): array
    {
        if ($classroomIds === []) {
            return [];
        }

        $submissions = Submission::query()
            ->with(['assignment.classroom', 'files', 'grade', 'learner', 'quizAttempt.course', 'quizAttempt.lesson'])
            ->withCount('files')
            ->whereIn('classroom_id', $classroomIds)
            ->where(function ($query): void {
                $query->whereIn('status', [
                    SubmissionStatus::Submitted,
                    SubmissionStatus::Late,
                    SubmissionStatus::Resubmitted,
                    SubmissionStatus::Returned,
                ])->orWhereHas('grade', fn ($gradeQuery) => $gradeQuery->whereIn('status', [
                    AssignmentGradeStatus::Graded,
                    AssignmentGradeStatus::Returned,
                    AssignmentGradeStatus::NeedsRevision,
                ]));
            })
            ->get();

        return $submissions
            ->map(fn (Submission $submission): array => $this->reviewQueueRow($submission))
            ->sort(fn (array $first, array $second): int => $this->compareReviewRows($first, $second))
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<string, int>
     */
    private function reviewQueueSummary(array $rows): array
    {
        $collection = collect($rows);

        return [
            'toReview' => $collection->filter(fn (array $row): bool => in_array('to_review', $row['tabs'], true))->count(),
            'resubmitted' => $collection->filter(fn (array $row): bool => in_array('resubmitted', $row['tabs'], true))->count(),
            'needsRevision' => $collection->filter(fn (array $row): bool => in_array('needs_revision', $row['tabs'], true))->count(),
            'graded' => $collection->filter(fn (array $row): bool => in_array('graded', $row['tabs'], true))->count(),
            'all' => $collection->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function reviewQueueRow(Submission $submission): array
    {
        $assignment = $submission->assignment;
        $grade = $submission->grade;
        $learner = $submission->learner;
        $quizAttempt = $submission->quizAttempt;
        $classroom = $assignment->classroom ?? Classroom::query()->find($submission->classroom_id);
        $gradeStatus = $grade instanceof AssignmentGrade
            ? (string) $this->enumValue($grade->getAttribute('status'))
            : AssignmentGradeStatus::Pending->value;
        $submissionStatus = (string) $this->enumValue($submission->getAttribute('status'));
        $sourceType = $assignment instanceof ClassroomAssignment
            ? (string) $this->enumValue($assignment->getAttribute('source_type'))
            : null;
        $tabs = $this->reviewTabs($submissionStatus, $gradeStatus);
        $target = $this->reviewTarget($submission, $grade);
        $submittedAt = $submission->submitted_at;

        return [
            'id' => $submission->id,
            'submissionId' => $submission->id,
            'assignmentId' => $submission->assignment_id,
            'gradeId' => $grade?->id,
            'quizAttemptId' => $submission->quiz_attempt_id,
            'studentName' => $learner?->name,
            'studentEmail' => $learner?->email,
            'assignmentTitle' => $assignment?->title,
            'classroomId' => $submission->classroom_id,
            'classroomName' => $classroom?->name,
            'courseTitle' => $quizAttempt?->course?->title,
            'lessonTitle' => $quizAttempt?->lesson?->title,
            'itemType' => $sourceType === AssignmentSourceType::Quiz->value || $submission->quiz_attempt_id !== null ? 'quiz' : 'assignment',
            'submissionStatus' => $submissionStatus,
            'submittedAt' => $this->dates->iso($submittedAt),
            'dueAt' => $this->dates->iso($assignment?->due_at),
            'attemptNo' => $submission->attempt_no,
            'attachmentsCount' => (int) ($submission->files_count ?? 0),
            'gradeStatus' => $gradeStatus,
            'tabs' => $tabs,
            'primaryTab' => $this->primaryReviewTab($tabs),
            'cta' => $target['label'],
            'targetUrl' => $target['url'],
            'sortSubmittedAt' => $this->timestamp($submittedAt, PHP_INT_MAX),
            'sortGradedAt' => $this->timestamp($grade?->getAttribute('graded_at'), $this->timestamp($grade?->getAttribute('returned_at'), 0)),
        ];
    }

    /**
     * @return list<string>
     */
    private function reviewTabs(string $submissionStatus, string $gradeStatus): array
    {
        $tabs = ['all'];

        if (in_array($gradeStatus, [AssignmentGradeStatus::Graded->value, AssignmentGradeStatus::Returned->value], true)) {
            $tabs[] = 'graded';

            return $tabs;
        }

        if (in_array($submissionStatus, [SubmissionStatus::Submitted->value, SubmissionStatus::Late->value, SubmissionStatus::Resubmitted->value], true)) {
            $tabs[] = 'to_review';
        }

        if ($submissionStatus === SubmissionStatus::Resubmitted->value) {
            $tabs[] = 'resubmitted';
        }

        if ($gradeStatus === AssignmentGradeStatus::NeedsRevision->value && ! in_array('to_review', $tabs, true)) {
            $tabs[] = 'needs_revision';
        }

        return array_values($tabs);
    }

    /**
     * @param  list<string>  $tabs
     */
    private function primaryReviewTab(array $tabs): string
    {
        foreach (['resubmitted', 'to_review', 'needs_revision', 'graded'] as $tab) {
            if (in_array($tab, $tabs, true)) {
                return $tab;
            }
        }

        return 'all';
    }

    /**
     * @return array{label: string, url: string|null}
     */
    private function reviewTarget(Submission $submission, ?AssignmentGrade $grade): array
    {
        $submissionStatus = (string) $this->enumValue($submission->getAttribute('status'));

        if ($grade instanceof AssignmentGrade && $submission->quiz_attempt_id !== null) {
            return [
                'label' => 'review_quiz',
                'url' => route('lms.classrooms.gradebook.quiz-review', [$submission->classroom_id, $grade->id], false),
            ];
        }

        if ($grade instanceof AssignmentGrade && in_array($this->enumValue($grade->getAttribute('status')), [AssignmentGradeStatus::Graded->value, AssignmentGradeStatus::Returned->value], true)) {
            return [
                'label' => 'view_feedback',
                'url' => route('lms.classrooms.gradebook.submissions.show', [$submission->classroom_id, $submission->id], false),
            ];
        }

        return [
            'label' => $submissionStatus === SubmissionStatus::Resubmitted->value ? 'continue_grading' : 'review_submission',
            'url' => route('lms.classrooms.gradebook.submissions.show', [$submission->classroom_id, $submission->id], false),
        ];
    }

    /**
     * @param  array<string, mixed>  $first
     * @param  array<string, mixed>  $second
     */
    private function compareReviewRows(array $first, array $second): int
    {
        $priority = $this->reviewSortPriority((string) $first['primaryTab']) <=> $this->reviewSortPriority((string) $second['primaryTab']);

        if ($priority !== 0) {
            return $priority;
        }

        if (($first['primaryTab'] ?? null) === 'graded') {
            return ((int) $second['sortGradedAt']) <=> ((int) $first['sortGradedAt']);
        }

        return ((int) $first['sortSubmittedAt']) <=> ((int) $second['sortSubmittedAt']);
    }

    private function reviewSortPriority(string $tab): int
    {
        return match ($tab) {
            'resubmitted' => 0,
            'to_review' => 1,
            'needs_revision' => 2,
            'graded' => 3,
            default => 4,
        };
    }

    /**
     * @param  array<int, string>  $classroomIds
     * @return array<int, array<string, mixed>>
     */
    private function overdueAssignments(array $classroomIds): array
    {
        $assignments = ClassroomAssignment::query()
            ->with('classroom:id,name')
            ->whereIn('classroom_id', $classroomIds)
            ->where('status', AssignmentStatus::Published)
            ->whereNotNull('due_at')
            ->where('due_at', '<', now())
            ->orderBy('due_at')
            ->get();

        $assignmentIds = $assignments->pluck('id')->all();

        $learnerCounts = ClassroomMember::query()
            ->whereIn('classroom_id', $classroomIds)
            ->where('position_code', ClassroomPosition::Student)
            ->where('status', ClassroomMemberStatus::Active)
            ->select('classroom_id')
            ->selectRaw('count(*) as aggregate')
            ->groupBy('classroom_id')
            ->pluck('aggregate', 'classroom_id');

        $submittedCounts = Submission::query()
            ->whereIn('assignment_id', $assignmentIds)
            ->whereIn('status', [SubmissionStatus::Submitted, SubmissionStatus::Late, SubmissionStatus::Resubmitted])
            ->select('assignment_id')
            ->selectRaw('count(*) as aggregate')
            ->groupBy('assignment_id')
            ->pluck('aggregate', 'assignment_id');

        return $assignments
            ->map(fn (ClassroomAssignment $assignment): array => [
                'id' => $assignment->id,
                'title' => $assignment->title,
                'classroomId' => $assignment->classroom_id,
                'classroomName' => $assignment->classroom?->name,
                'dueAt' => $this->dates->iso($assignment->due_at),
                'learnerCount' => (int) $learnerCounts->get($assignment->classroom_id, 0),
                'missingCount' => max(0, (int) $learnerCounts->get($assignment->classroom_id, 0) - (int) $submittedCounts->get($assignment->id, 0)),
                'submittedCount' => (int) $submittedCounts->get($assignment->id, 0),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function gradeRow(AssignmentGrade $grade): array
    {
        $assignment = ClassroomAssignment::query()->find($grade->assignment_id);

        return [
            'id' => $grade->id,
            'assignmentTitle' => $assignment?->title,
            'score' => $grade->score,
            'maxScore' => $grade->max_score,
            'status' => $this->enumValue($grade->getAttribute('status')),
            'returnedAt' => $this->dates->iso($grade->returned_at),
            'feedbackReadAt' => $this->dates->iso($grade->feedback_read_at),
        ];
    }

    private function enumValue(mixed $value): mixed
    {
        return $value instanceof BackedEnum ? $value->value : $value;
    }

    private function timestamp(mixed $value, int $default): int
    {
        return $value instanceof CarbonInterface ? $value->getTimestamp() : $default;
    }
}
