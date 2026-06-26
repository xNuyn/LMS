<?php

namespace Modules\LMS\Services\Student;

use BackedEnum;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Core\Models\User;
use Modules\Core\Support\Date\DateFormatter;
use Modules\LMS\Enums\AssignmentGradeStatus;
use Modules\LMS\Enums\AssignmentSourceType;
use Modules\LMS\Enums\AssignmentStatus;
use Modules\LMS\Enums\ClassroomCourseStatus;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Enums\ClassroomStatus;
use Modules\LMS\Enums\ProgressStatus;
use Modules\LMS\Enums\SubmissionStatus;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\ClassroomCourse;
use Modules\LMS\Models\ClassroomMember;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\MediaAsset;
use Modules\LMS\Models\MediaAttachment;
use Modules\LMS\Models\QuizAttempt;
use Modules\LMS\Models\QuizVersion;
use Modules\LMS\Models\RubricCriterion;
use Modules\LMS\Models\Submission;
use Modules\LMS\Models\SubmissionFile;
use Modules\LMS\Models\SubmissionReview;

class StudentAssignmentService
{
    public function __construct(
        private readonly DateFormatter $dates,
        private readonly StudentProgressService $progress,
        private readonly StudentUpcomingWorkService $upcomingWork,
        private readonly StudentActivityEventService $activityEvents,
        private readonly StudentNotificationTriggerService $notifications,
        private readonly ClassroomCourseSnapshot $snapshots,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function assignments(User $learner): array
    {
        $this->notifications->syncDeadlineNotifications($learner);

        $classroomIds = $this->visibleClassroomIds($learner);
        $assignments = ClassroomAssignment::query()
            ->with('classroom')
            ->whereIn('classroom_id', $classroomIds)
            ->whereIn('status', [AssignmentStatus::Published, AssignmentStatus::Closed])
            ->orderByRaw('due_at IS NULL, due_at ASC')
            ->get();
        $submissions = Submission::query()
            ->where('learner_id', $learner->id)
            ->where('is_current', true)
            ->whereIn('assignment_id', $assignments->pluck('id')->all())
            ->get()
            ->keyBy('assignment_id');
        $grades = AssignmentGrade::query()
            ->with('quizAttempt')
            ->where('learner_id', $learner->id)
            ->whereIn('assignment_id', $assignments->pluck('id')->all())
            ->get()
            ->keyBy('assignment_id');
        $rows = $assignments
            ->map(fn (ClassroomAssignment $assignment): array => $this->assignmentRow(
                $learner,
                $assignment,
                $submissions->get($assignment->id),
                $grades->get($assignment->id),
            ))
            ->sortBy(fn (array $assignment): array => $this->assignmentSortKey($assignment))
            ->values();

        return [
            'assignments' => $rows->all(),
            'summary' => $this->assignmentSummary($rows),
            'filters' => [
                'keyword' => null,
                'classroom_id' => null,
                'status' => null,
                'due' => null,
            ],
            'can' => [
                'viewAssignments' => true,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function assignment(User $learner, ClassroomAssignment $assignment): array
    {
        $this->assertAssignmentAccess($learner, $assignment);
        $submission = $this->currentSubmission($learner, $assignment);

        return [
            'assignment' => $this->assignmentDetail($learner, $assignment),
            'submission' => $submission instanceof Submission ? $this->submissionDetail($submission) : null,
            'history' => $this->submissionHistory($learner, $assignment),
            'can' => [
                'viewAssignment' => true,
                'saveDraft' => $this->canSave($assignment, $submission),
                'submit' => $this->canSubmit($assignment, $submission),
                'resubmit' => $this->canResubmit($assignment, $submission),
                'startQuiz' => $this->canStartQuiz($assignment),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function saveDraft(User $learner, ClassroomAssignment $assignment, array $attributes): Submission
    {
        $this->assertAssignmentAccess($learner, $assignment);
        $this->assertAssignmentActionAccess($learner, $assignment);
        $this->assertAssignmentOpen($assignment);
        $submission = $this->currentSubmission($learner, $assignment);
        $this->assertCanSave($assignment, $submission);

        return DB::transaction(function () use ($assignment, $attributes, $learner): Submission {
            $submission = Submission::query()->updateOrCreate(
                [
                    'assignment_id' => $assignment->id,
                    'learner_id' => $learner->id,
                    'is_current' => true,
                ],
                [
                    'company_id' => $assignment->company_id,
                    'classroom_id' => $assignment->classroom_id,
                    'attempt_no' => $this->nextAttemptNo($learner, $assignment, false),
                    'status' => SubmissionStatus::Draft,
                    'body_md' => $attributes['body_md'] ?? null,
                    'submitted_at' => null,
                    'returned_at' => null,
                ],
            );

            $this->syncSubmissionFiles($learner, $assignment, $submission, $attributes);

            return $submission->refresh();
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function submit(User $learner, ClassroomAssignment $assignment, array $attributes): Submission
    {
        $this->assertAssignmentAccess($learner, $assignment);
        $this->assertAssignmentActionAccess($learner, $assignment);
        $this->assertAssignmentOpen($assignment);
        $submission = $this->currentSubmission($learner, $assignment);
        $this->assertCanSubmit($assignment, $submission);

        return DB::transaction(function () use ($assignment, $attributes, $learner): Submission {
            $submission = Submission::query()->updateOrCreate(
                [
                    'assignment_id' => $assignment->id,
                    'learner_id' => $learner->id,
                    'is_current' => true,
                ],
                [
                    'company_id' => $assignment->company_id,
                    'classroom_id' => $assignment->classroom_id,
                    'attempt_no' => $this->nextAttemptNo($learner, $assignment, false),
                    'body_md' => $attributes['body_md'] ?? null,
                ],
            );

            $submission->update([
                'status' => $this->isLate($assignment) ? SubmissionStatus::Late : SubmissionStatus::Submitted,
                'submitted_at' => now(),
            ]);
            $this->syncSubmissionFiles($learner, $assignment, $submission, $attributes);
            $this->syncPendingGrade($learner, $assignment, $submission->refresh());

            $submission = $submission->refresh();
            $this->activityEvents->recordAssignmentSubmitted($learner, $assignment, $submission);

            return $submission;
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function resubmit(User $learner, ClassroomAssignment $assignment, array $attributes): Submission
    {
        $this->assertAssignmentAccess($learner, $assignment);
        $this->assertAssignmentActionAccess($learner, $assignment);
        $this->assertAssignmentOpen($assignment);
        $current = $this->currentSubmission($learner, $assignment);

        if (! $current instanceof Submission || $current->getAttribute('status') !== SubmissionStatus::Returned) {
            throw ValidationException::withMessages([
                'action' => 'Only returned submissions can be resubmitted.',
            ]);
        }

        return DB::transaction(function () use ($assignment, $attributes, $current, $learner): Submission {
            $current->update(['is_current' => false]);

            $submission = Submission::query()->create([
                'company_id' => $assignment->company_id,
                'classroom_id' => $assignment->classroom_id,
                'assignment_id' => $assignment->id,
                'learner_id' => $learner->id,
                'attempt_no' => $this->nextAttemptNo($learner, $assignment),
                'is_current' => true,
                'status' => SubmissionStatus::Resubmitted,
                'body_md' => $attributes['body_md'] ?? null,
                'submitted_at' => now(),
            ]);

            $oldFiles = SubmissionFile::query()
                ->with('mediaAsset:id,uploaded_by')
                ->where('submission_id', $current->id)
                ->get();
            foreach ($oldFiles as $oldFile) {
                if ($oldFile->mediaAsset?->uploaded_by !== $learner->id) {
                    continue;
                }

                SubmissionFile::query()->create([
                    'company_id' => $oldFile->company_id,
                    'submission_id' => $submission->id,
                    'media_asset_id' => $oldFile->media_asset_id,
                ]);
            }

            $this->syncSubmissionFiles($learner, $assignment, $submission, $attributes);
            $this->syncPendingGrade($learner, $assignment, $submission);
            $this->activityEvents->recordAssignmentResubmitted($learner, $assignment, $submission);

            return $submission;
        }, 3);
    }

    /**
     * @return array<string, mixed>
     */
    public function feedback(User $learner): array
    {
        $feedback = $this->feedbackQuery($learner)
            ->latest('returned_at')
            ->get()
            ->map(fn (AssignmentGrade $grade): array => $this->feedbackRow($grade))
            ->sortBy(fn (array $item): array => $this->feedbackSortKey($item))
            ->values();

        return [
            'feedback' => $feedback->all(),
            'summary' => $this->feedbackSummary($feedback),
            'can' => [
                'viewFeedback' => true,
                'markAllRead' => $feedback->whereNull('feedbackReadAt')->count() > 1,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function feedbackDetail(User $learner, AssignmentGrade $grade, bool $markRead = false): array
    {
        $this->assertGradeAccess($learner, $grade);

        if ($markRead && $grade->feedback_read_at === null) {
            $grade->update(['feedback_read_at' => now()]);
            $grade = $grade->refresh();
            $this->activityEvents->recordFeedbackRead($learner, $grade);
        }

        $review = SubmissionReview::query()
            ->with('rubric.criteria')
            ->where('grade_id', $grade->id)
            ->latest('reviewed_at')
            ->first();
        $rawCriterionScores = $review instanceof SubmissionReview
            ? $review->getAttribute('criterion_scores_json')
            : null;
        $criterionScores = is_array($rawCriterionScores) ? $rawCriterionScores : [];

        $grade->loadMissing('submission');

        $feedbackRow = $this->feedbackRow($grade);
        $submission = $grade->submission;
        $teacherComment = $this->teacherComment($grade, $review);
        $teacherCommentSource = $teacherComment === null
            ? null
            : ($this->nonBlankString($grade->feedback_md) !== null ? 'grade' : 'review');

        return [
            'grade' => $feedbackRow,
            'teacherCommentMd' => $teacherComment,
            'teacherCommentSource' => $teacherCommentSource,
            'submission' => ($feedbackRow['itemType'] ?? null) === 'assignment' && $submission instanceof Submission
                ? $this->submissionDetail($submission)
                : null,
            'rubric' => $this->rubricDetail($review, $criterionScores),
            'revisionRequest' => [
                'required' => $grade->getAttribute('status') === AssignmentGradeStatus::NeedsRevision,
                'dueAt' => null,
                'message' => $teacherComment,
            ],
            'can' => [
                'viewFeedback' => true,
                'markRead' => $grade->feedback_read_at === null,
                'startRevision' => in_array($grade->getAttribute('status'), [
                    AssignmentGradeStatus::Returned,
                    AssignmentGradeStatus::NeedsRevision,
                ], true),
            ],
        ];
    }

    private function teacherComment(AssignmentGrade $grade, ?SubmissionReview $review): ?string
    {
        return $this->nonBlankString($grade->feedback_md)
            ?? $this->nonBlankString($review?->review_md);
    }

    /**
     * @param  array<int|string, mixed>  $criterionScores
     * @return array<string, mixed>|null
     */
    private function rubricDetail(?SubmissionReview $review, array $criterionScores): ?array
    {
        if (! $review instanceof SubmissionReview) {
            return null;
        }

        $rubric = $review->rubric;
        $criteria = $rubric?->criteria?->values() ?? collect();
        $hasRubricData = $review->rubric_id !== null || $criteria->isNotEmpty() || $criterionScores !== [];

        if (! $hasRubricData) {
            return null;
        }

        return [
            'id' => $rubric?->id,
            'title' => $rubric?->title,
            'totalScore' => $review->total_score,
            'criteria' => $criteria->map(fn (RubricCriterion $criterion): array => [
                'id' => $criterion->id,
                'title' => $criterion->title,
                'maxScore' => $criterion->max_score,
            ])->values()->all(),
            'scores' => $criteria->map(fn (RubricCriterion $criterion): array => [
                'id' => $criterion->id,
                'title' => $criterion->title,
                'score' => $this->criterionScore($criterionScores, $criterion),
                'comment' => $this->criterionComment($criterionScores, $criterion),
                'maxScore' => $criterion->max_score,
            ])
                ->values()
                ->all(),
        ];
    }

    /**
     * @param  array<int|string, mixed>  $criterionScores
     */
    private function criterionScore(array $criterionScores, RubricCriterion $criterion): mixed
    {
        if (array_key_exists($criterion->id, $criterionScores)) {
            $score = $criterionScores[$criterion->id];

            return is_array($score) ? ($score['score'] ?? 0) : $score;
        }

        foreach ($criterionScores as $scoreRow) {
            if (! is_array($scoreRow) || ($scoreRow['criterion_id'] ?? null) !== $criterion->id) {
                continue;
            }

            return $scoreRow['score'] ?? 0;
        }

        return 0;
    }

    /**
     * @param  array<int|string, mixed>  $criterionScores
     */
    private function criterionComment(array $criterionScores, RubricCriterion $criterion): ?string
    {
        if (array_key_exists($criterion->id, $criterionScores)) {
            $score = $criterionScores[$criterion->id];

            return is_array($score) && is_string($score['comment'] ?? null)
                ? $score['comment']
                : null;
        }

        foreach ($criterionScores as $scoreRow) {
            if (! is_array($scoreRow) || ($scoreRow['criterion_id'] ?? null) !== $criterion->id) {
                continue;
            }

            return is_string($scoreRow['comment'] ?? null) ? $scoreRow['comment'] : null;
        }

        return null;
    }

    public function markFeedbackRead(User $learner, AssignmentGrade $grade): AssignmentGrade
    {
        $this->assertGradeAccess($learner, $grade);

        if ($grade->feedback_read_at === null) {
            $grade->update(['feedback_read_at' => now()]);
            $grade = $grade->refresh();
            $this->activityEvents->recordFeedbackRead($learner, $grade);
        }

        return $grade->refresh();
    }

    public function markAllFeedbackRead(User $learner): int
    {
        $grades = $this->feedbackQuery($learner)
            ->whereNull('feedback_read_at')
            ->get();

        $grades->each(function (AssignmentGrade $grade) use ($learner): void {
            $grade->update(['feedback_read_at' => now()]);
            $this->activityEvents->recordFeedbackRead($learner, $grade->refresh());
        });

        return $grades->count();
    }

    public function recordQuizAttempt(User $learner, QuizAttempt $attempt): Submission
    {
        $assignment = ClassroomAssignment::query()->findOrFail($attempt->assignment_id);
        $this->assertAssignmentAccess($learner, $assignment);
        $this->assertAssignmentActionAccess($learner, $assignment);

        return DB::transaction(function () use ($assignment, $attempt, $learner): Submission {
            Submission::query()
                ->where('assignment_id', $assignment->id)
                ->where('learner_id', $learner->id)
                ->where('is_current', true)
                ->where(function ($query) use ($attempt): void {
                    $query->whereNull('quiz_attempt_id')
                        ->orWhere('quiz_attempt_id', '!=', $attempt->id);
                })
                ->update(['is_current' => false]);

            $submission = Submission::query()->updateOrCreate(
                [
                    'assignment_id' => $assignment->id,
                    'learner_id' => $learner->id,
                    'quiz_attempt_id' => $attempt->id,
                ],
                [
                    'company_id' => $assignment->company_id,
                    'classroom_id' => $assignment->classroom_id,
                    'attempt_no' => $attempt->attempt_no,
                    'is_current' => true,
                    'status' => $this->isLate($assignment) ? SubmissionStatus::Late : SubmissionStatus::Submitted,
                    'body_md' => null,
                    'submitted_at' => $attempt->submitted_at,
                    'returned_at' => null,
                ],
            );

            $grade = $this->syncQuizGrade($learner, $assignment, $submission->refresh(), $attempt);

            $submission = $submission->refresh();
            $this->activityEvents->recordAssignmentSubmitted($learner, $assignment, $submission);
            $this->notifications->notifyQuizResultAvailable($grade);

            return $submission;
        }, 3);
    }

    /**
     * @return array<string, mixed>
     */
    public function progress(User $learner): array
    {
        $this->notifications->syncDeadlineNotifications($learner);

        $classroomIds = $this->visibleClassroomIds($learner);
        $openClassroomIds = $this->activeClassroomIds($learner);
        $classroomCourses = $this->activeClassroomCourses($classroomIds);
        $courseRows = $classroomCourses
            ->map(fn (ClassroomCourse $classroomCourse): ?array => $this->progressCourseRow($learner, $classroomCourse))
            ->filter()
            ->values();
        $completedLessons = (int) $courseRows->sum('completedLessons');
        $totalLessons = (int) $courseRows->sum('totalLessons');
        $pendingAssignments = $this->pendingAssignments($learner, $openClassroomIds, 3);

        return [
            'overview' => [
                'activeClasses' => count($classroomIds),
                'activeCourses' => $classroomCourses->count(),
                'completedLessons' => $completedLessons,
                'totalLessons' => $totalLessons,
                'completionRate' => $totalLessons === 0 ? 0 : round($completedLessons / $totalLessons * 100, 2),
                'pendingAssignments' => $this->pendingAssignmentCount($learner, $openClassroomIds),
                'returnedFeedback' => $this->feedbackQuery($learner)->count(),
                'nextMilestone' => $this->nextMilestone($completedLessons, $totalLessons),
            ],
            'nextAction' => $this->nextRecommendedAction($pendingAssignments, $courseRows->all()),
            'pendingAssignments' => $pendingAssignments,
            'byClass' => $this->progressByClass($learner, $courseRows->all(), $classroomIds),
            'byCourse' => $courseRows->all(),
            'activity' => $this->activityEvents->timeline($learner),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function visibleClassroomIds(User $learner): array
    {
        return ClassroomMember::query()
            ->join('lms_classrooms', 'lms_classroom_members.classroom_id', '=', 'lms_classrooms.id')
            ->where('user_id', $learner->id)
            ->where('position_code', ClassroomPosition::Student)
            ->where('lms_classroom_members.status', ClassroomMemberStatus::Active)
            ->where('lms_classrooms.status', ClassroomStatus::Active)
            ->where(function ($query): void {
                $query->whereNull('lms_classrooms.starts_at')
                    ->orWhere('lms_classrooms.starts_at', '<=', now());
            })
            ->pluck('lms_classroom_members.classroom_id')
            ->map(fn (mixed $classroomId): string => (string) $classroomId)
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function activeClassroomIds(User $learner): array
    {
        return ClassroomMember::query()
            ->join('lms_classrooms', 'lms_classroom_members.classroom_id', '=', 'lms_classrooms.id')
            ->where('user_id', $learner->id)
            ->where('position_code', ClassroomPosition::Student)
            ->where('lms_classroom_members.status', ClassroomMemberStatus::Active)
            ->where('lms_classrooms.status', ClassroomStatus::Active)
            ->where(function ($query): void {
                $query->whereNull('lms_classrooms.starts_at')
                    ->orWhere('lms_classrooms.starts_at', '<=', now());
            })
            ->where(function ($query): void {
                $query->whereNull('lms_classrooms.ends_at')
                    ->orWhere('lms_classrooms.ends_at', '>=', now());
            })
            ->pluck('lms_classroom_members.classroom_id')
            ->map(fn (mixed $classroomId): string => (string) $classroomId)
            ->values()
            ->all();
    }

    private function classroomIsOpenForLearning(ClassroomAssignment $assignment): bool
    {
        return Classroom::query()
            ->whereKey($assignment->classroom_id)
            ->where('status', ClassroomStatus::Active)
            ->where(function ($query): void {
                $query->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', now());
            })
            ->where(function ($query): void {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', now());
            })
            ->exists();
    }

    private function assertAssignmentAccess(User $learner, ClassroomAssignment $assignment): void
    {
        abort_unless(in_array($assignment->classroom_id, $this->visibleClassroomIds($learner), true), 403);
    }

    private function assertAssignmentActionAccess(User $learner, ClassroomAssignment $assignment): void
    {
        abort_unless(in_array($assignment->classroom_id, $this->activeClassroomIds($learner), true), 403);
    }

    private function assertGradeAccess(User $learner, AssignmentGrade $grade): void
    {
        abort_unless(
            $grade->learner_id === $learner->id
            && in_array($grade->classroom_id, $this->visibleClassroomIds($learner), true),
            403,
        );

        abort_unless(in_array($grade->getAttribute('status'), [
            AssignmentGradeStatus::Graded,
            AssignmentGradeStatus::Returned,
            AssignmentGradeStatus::NeedsRevision,
        ], true), 403);
    }

    private function assertAssignmentOpen(ClassroomAssignment $assignment): void
    {
        if ($assignment->getAttribute('status') !== AssignmentStatus::Published) {
            throw ValidationException::withMessages([
                'action' => 'This assignment is not open for submission.',
            ]);
        }
    }

    private function assertCanSave(ClassroomAssignment $assignment, ?Submission $submission): void
    {
        if (! $this->canSave($assignment, $submission)) {
            throw ValidationException::withMessages([
                'action' => 'This assignment cannot be saved as a draft in its current state.',
            ]);
        }
    }

    private function assertCanSubmit(ClassroomAssignment $assignment, ?Submission $submission): void
    {
        if (! $this->canSubmit($assignment, $submission)) {
            throw ValidationException::withMessages([
                'action' => 'This assignment cannot be submitted in its current state.',
            ]);
        }
    }

    private function isPastDeadline(ClassroomAssignment $assignment): bool
    {
        $dueAt = $assignment->getAttribute('due_at');

        if ($dueAt instanceof CarbonInterface) {
            return $dueAt->isPast();
        }

        return is_string($dueAt) && $dueAt !== '' && Carbon::parse($dueAt)->isPast();
    }

    private function isLate(ClassroomAssignment $assignment): bool
    {
        return $this->isPastDeadline($assignment);
    }

    private function currentSubmission(User $learner, ClassroomAssignment $assignment): ?Submission
    {
        return Submission::query()
            ->where('assignment_id', $assignment->id)
            ->where('learner_id', $learner->id)
            ->where('is_current', true)
            ->first();
    }

    private function nextAttemptNo(User $learner, ClassroomAssignment $assignment, bool $increment = true): int
    {
        $maxAttempt = (int) Submission::query()
            ->where('assignment_id', $assignment->id)
            ->where('learner_id', $learner->id)
            ->max('attempt_no');

        return $increment ? $maxAttempt + 1 : max(1, $maxAttempt);
    }

    private function syncPendingGrade(User $learner, ClassroomAssignment $assignment, Submission $submission): AssignmentGrade
    {
        return AssignmentGrade::query()->updateOrCreate(
            [
                'assignment_id' => $assignment->id,
                'learner_id' => $learner->id,
            ],
            [
                'company_id' => $assignment->company_id,
                'classroom_id' => $assignment->classroom_id,
                'submission_id' => $submission->id,
                'quiz_attempt_id' => null,
                'max_score' => $assignment->max_score,
                'status' => AssignmentGradeStatus::Pending,
                'feedback_read_at' => null,
            ],
        );
    }

    private function syncQuizGrade(User $learner, ClassroomAssignment $assignment, Submission $submission, QuizAttempt $attempt): AssignmentGrade
    {
        $score = $attempt->score;
        $status = $score === null ? AssignmentGradeStatus::Pending : AssignmentGradeStatus::Graded;

        return AssignmentGrade::query()->updateOrCreate(
            [
                'assignment_id' => $assignment->id,
                'learner_id' => $learner->id,
            ],
            [
                'company_id' => $assignment->company_id,
                'classroom_id' => $assignment->classroom_id,
                'submission_id' => $submission->id,
                'quiz_attempt_id' => $attempt->id,
                'score' => $score,
                'max_score' => $attempt->max_score ?? $assignment->max_score,
                'passed' => $attempt->passed,
                'status' => $status,
                'graded_at' => $score === null ? null : now(),
                'feedback_read_at' => null,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function syncSubmissionFiles(User $learner, ClassroomAssignment $assignment, Submission $submission, array $attributes): void
    {
        $hasNewFiles = array_key_exists('files', $attributes) && is_array($attributes['files']);
        $shouldSyncExistingFiles = filter_var(
            $attributes['sync_existing_files'] ?? false,
            FILTER_VALIDATE_BOOL
        );
        $hasExistingIds = $shouldSyncExistingFiles || array_key_exists('existing_file_ids', $attributes);

        if (! $hasNewFiles && ! $hasExistingIds) {
            $this->ensureSubmissionHasContent($assignment, $submission, $attributes);

            return;
        }

        $storedKeys = [];
        $assetsToDeleteAfterCommit = collect();

        try {
            $retainedAssetIds = null;

            if ($hasExistingIds) {
                $retainedAssetIds = $this->retainExistingFiles($learner, $assignment, $submission, $attributes);
            }

            if ($hasNewFiles) {
                $newAssetIds = $this->storeNewFiles($learner, $assignment, $submission, $attributes['files'], $storedKeys);

                if (is_array($retainedAssetIds)) {
                    $retainedAssetIds = array_merge($retainedAssetIds, $newAssetIds);
                }
            }

            if (is_array($retainedAssetIds)) {
                $filesToDelete = SubmissionFile::query()
                    ->with('mediaAsset')
                    ->where('submission_id', $submission->id)
                    ->whereNotIn('media_asset_id', $retainedAssetIds)
                    ->get();

                $finalFileCount = SubmissionFile::query()
                    ->where('submission_id', $submission->id)
                    ->count() - $filesToDelete->count();

                $this->ensureSubmissionHasContent($assignment, $submission, $attributes, $finalFileCount);

                foreach ($filesToDelete as $file) {
                    $asset = $file->mediaAsset;
                    $canDeleteAsset = $asset instanceof MediaAsset
                        && ! SubmissionFile::query()
                            ->where('media_asset_id', $asset->id)
                            ->whereKeyNot($file->id)
                            ->exists()
                        && ! MediaAttachment::query()
                            ->where('media_asset_id', $asset->id)
                            ->exists();

                    $file->delete();

                    if ($canDeleteAsset) {
                        $assetsToDeleteAfterCommit->push($asset);
                    }
                }
            } else {
                $this->ensureSubmissionHasContent($assignment, $submission, $attributes);
            }

            if ($assetsToDeleteAfterCommit->isNotEmpty()) {
                DB::afterCommit(function () use ($assetsToDeleteAfterCommit): void {
                    $assetsToDeleteAfterCommit->each(function (MediaAsset $asset): void {
                        $isStillUsed = SubmissionFile::query()
                            ->where('media_asset_id', $asset->id)
                            ->exists()
                            || MediaAttachment::query()
                                ->where('media_asset_id', $asset->id)
                                ->exists();

                        if ($isStillUsed) {
                            return;
                        }

                        Storage::disk($asset->disk)->delete($asset->path);
                        $asset->forceDelete();
                    });
                });
            }
        } catch (\Throwable $e) {
            $disk = config('filesystems.default', 'local');
            foreach ($storedKeys as $key) {
                Storage::disk($disk)->delete($key);
            }
            throw $e;
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<int, string>
     */
    private function retainExistingFiles(User $learner, ClassroomAssignment $assignment, Submission $submission, array $attributes): array
    {
        $rawIds = is_array($attributes['existing_file_ids'] ?? null) ? $attributes['existing_file_ids'] : [];

        $requestedIds = collect($rawIds)
            ->filter(fn (mixed $id): bool => is_string($id) && $id !== '')
            ->unique()
            ->values();

        if ($requestedIds->isEmpty()) {
            return [];
        }

        return SubmissionFile::query()
            ->whereHas('mediaAsset', fn ($query) => $query
                ->where('company_id', $assignment->company_id)
                ->where('uploaded_by', $learner->id))
            ->where('submission_id', $submission->id)
            ->whereIn('media_asset_id', $requestedIds)
            ->pluck('media_asset_id')
            ->all();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function ensureSubmissionHasContent(ClassroomAssignment $assignment, Submission $submission, array $attributes, ?int $finalFileCount = null): void
    {
        $action = $attributes['action'] ?? null;
        $body = trim((string) ($attributes['body_md'] ?? ''));

        if ($assignment->getAttribute('source_type') === AssignmentSourceType::Quiz || ! in_array($action, ['submit', 'resubmit'], true) || $body !== '') {
            return;
        }

        $finalFileCount ??= SubmissionFile::query()
            ->where('submission_id', $submission->id)
            ->count();

        if ($finalFileCount === 0) {
            throw ValidationException::withMessages([
                'body_md' => __('You must provide either text content or at least one valid file to submit.'),
            ]);
        }
    }

    /**
     * @param  array<int, mixed>  $files
     * @param  array<int, string>  $storedKeys
     * @return array<int, string>
     */
    private function storeNewFiles(User $learner, ClassroomAssignment $assignment, Submission $submission, array $files, array &$storedKeys): array
    {
        $disk = config('filesystems.default', 'local');
        $storedAssetIds = [];

        foreach ($files as $index => $file) {
            if (! $file instanceof UploadedFile) {
                throw ValidationException::withMessages([
                    "files.{$index}" => __('Invalid file format.'),
                ]);
            }

            $extension = $file->guessExtension() ?? 'bin';
            $filename = Str::uuid()->toString().'.'.$extension;
            $directory = 'lms/submissions/'.$submission->id;
            $key = $directory.'/'.$filename;
            $path = $file->getRealPath();

            if ($path === false) {
                throw ValidationException::withMessages([
                    "files.{$index}" => __('Unable to process the uploaded file. Please try again.'),
                ]);
            }

            $stream = fopen($path, 'r');

            if ($stream === false) {
                throw ValidationException::withMessages([
                    "files.{$index}" => __('Unable to open the uploaded file. Please try again.'),
                ]);
            }

            try {
                $stored = Storage::disk($disk)->put($key, $stream, ['visibility' => 'private']);
            } finally {
                fclose($stream);
            }

            if ($stored === false) {
                throw ValidationException::withMessages([
                    "files.{$index}" => __('Unable to store the file on the server. Please try again.'),
                ]);
            }

            $storedKeys[] = $key;

            $asset = MediaAsset::query()->create([
                'company_id' => $assignment->company_id,
                'disk' => $disk,
                'path' => $key,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                'size_bytes' => $file->getSize(),
                'checksum' => hash_file('sha256', $path),
                'asset_type' => 'document',
                'uploaded_by' => $learner->id,
            ]);

            SubmissionFile::query()->create([
                'company_id' => $assignment->company_id,
                'submission_id' => $submission->id,
                'media_asset_id' => $asset->id,
            ]);

            $storedAssetIds[] = $asset->id;
        }

        return $storedAssetIds;
    }

    private function canSave(ClassroomAssignment $assignment, ?Submission $submission): bool
    {
        return $assignment->getAttribute('source_type') !== AssignmentSourceType::Quiz
            && $this->classroomIsOpenForLearning($assignment)
            && $assignment->getAttribute('status') === AssignmentStatus::Published
            && ($submission === null || in_array($submission->getAttribute('status'), [
                SubmissionStatus::Draft,
            ], true));
    }

    private function canSubmit(ClassroomAssignment $assignment, ?Submission $submission): bool
    {
        return $this->canSave($assignment, $submission);
    }

    private function canResubmit(ClassroomAssignment $assignment, ?Submission $submission): bool
    {
        return $assignment->getAttribute('source_type') !== AssignmentSourceType::Quiz
            && $this->classroomIsOpenForLearning($assignment)
            && $assignment->getAttribute('status') === AssignmentStatus::Published
            && $submission instanceof Submission
            && $submission->getAttribute('status') === SubmissionStatus::Returned;
    }

    private function canStartQuiz(ClassroomAssignment $assignment): bool
    {
        return $assignment->getAttribute('source_type') === AssignmentSourceType::Quiz
            && $this->classroomIsOpenForLearning($assignment)
            && $assignment->getAttribute('status') === AssignmentStatus::Published;
    }

    /**
     * @return array<string, mixed>
     */
    private function assignmentRow(User $learner, ClassroomAssignment $assignment, ?Submission $submission = null, ?AssignmentGrade $grade = null): array
    {
        $classroom = $assignment->relationLoaded('classroom')
            ? $assignment->getRelation('classroom')
            : Classroom::query()->find($assignment->classroom_id);
        $submission ??= $this->currentSubmission($learner, $assignment);
        $grade ??= AssignmentGrade::query()
            ->with('quizAttempt')
            ->where('assignment_id', $assignment->id)
            ->where('learner_id', $learner->id)
            ->first();
        $grade?->loadMissing('quizAttempt');
        $submissionStatus = $submission instanceof Submission ? (string) $this->enumValue($submission->getAttribute('status')) : 'pending';
        $gradeStatus = $grade instanceof AssignmentGrade ? (string) $this->enumValue($grade->getAttribute('status')) : null;
        $sourceType = (string) $this->enumValue($assignment->getAttribute('source_type'));
        $itemType = $sourceType === AssignmentSourceType::Quiz->value ? 'quiz' : 'assignment';
        [$gradeScore, $gradeMaxScore] = $grade instanceof AssignmentGrade
            ? $this->feedbackScore($grade, $grade->quizAttempt, $itemType)
            : [null, null];
        $hasFeedback = $grade instanceof AssignmentGrade
            && (
                in_array($gradeStatus, [
                    AssignmentGradeStatus::Returned->value,
                    AssignmentGradeStatus::NeedsRevision->value,
                ], true)
                || (
                    $itemType === 'quiz'
                    && $gradeStatus === AssignmentGradeStatus::Graded->value
                    && $this->quizResultVisible($assignment, $grade)
                )
            );
        $displayGradeStatus = $gradeStatus === null || ! $hasFeedback
            ? null
            : $this->feedbackDisplayStatus($gradeStatus, $itemType, $gradeScore, $gradeMaxScore);
        $isClosed = $this->enumValue($assignment->getAttribute('status')) === AssignmentStatus::Closed->value;
        $workflow = $this->assignmentWorkflow($submissionStatus, $gradeStatus, $isClosed, $hasFeedback);
        $date = $this->assignmentDate($assignment, $submission, $grade, $workflow);
        $returnedAt = $grade instanceof AssignmentGrade
            ? $grade->getAttribute('returned_at')
            : $submission?->getAttribute('returned_at');
        $taskBucket = $this->assignmentTaskBucket($workflow, $displayGradeStatus, $hasFeedback);

        return [
            'id' => $assignment->id,
            'title' => $assignment->title,
            'classroomName' => $classroom instanceof Classroom ? $classroom->name : null,
            'status' => $this->enumValue($assignment->getAttribute('status')),
            'submissionStatus' => $submissionStatus,
            'sourceType' => $sourceType,
            'itemType' => $itemType,
            'dueAt' => $this->dates->iso($assignment->due_at),
            'submittedAt' => $this->dates->iso($submission?->getAttribute('submitted_at')),
            'returnedAt' => $this->dates->iso($returnedAt),
            'displayDate' => $this->dates->iso($date['date']),
            'dateKind' => $date['kind'],
            'deadlineBucket' => $this->upcomingWork->bucketFor($assignment->due_at, $learner),
            'dueStatus' => $this->assignmentDueStatus($assignment, $learner),
            'isClosed' => $isClosed,
            'workflow' => $workflow,
            'taskBucket' => $taskBucket,
            'action' => $this->assignmentCardAction($assignment, $submissionStatus, $gradeStatus, $isClosed, $hasFeedback),
            'feedbackId' => $hasFeedback ? $grade->id : null,
            'quizAttemptId' => $grade->quiz_attempt_id ?? $submission->quiz_attempt_id ?? null,
            'feedbackReadAt' => $hasFeedback ? $this->dates->iso($grade->getAttribute('feedback_read_at')) : null,
            'gradeStatus' => $displayGradeStatus,
            'rawGradeStatus' => $gradeStatus,
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $assignments
     * @return array<string, int>
     */
    private function assignmentSummary(Collection $assignments): array
    {
        return [
            'total' => $assignments->count(),
            'toDo' => $assignments->where('workflow', 'to_do')->count(),
            'toDoBucket' => $assignments->where('taskBucket', 'to_do')->count(),
            'inReview' => $assignments->where('taskBucket', 'in_review')->count(),
            'results' => $assignments->where('taskBucket', 'results')->count(),
            'submitted' => $assignments->where('workflow', 'submitted')->count(),
            'returned' => $assignments->where('workflow', 'returned')->count(),
            'closed' => $assignments->where('workflow', 'closed')->count(),
            'draft' => $assignments->where('workflow', 'draft')->count(),
            'late' => $assignments->where('workflow', 'late')->count(),
            'needsRevision' => $assignments->where('workflow', 'needs_revision')->count(),
            'unreadFeedback' => $assignments
                ->filter(fn (array $assignment): bool => ($assignment['feedbackId'] ?? null) !== null && ($assignment['feedbackReadAt'] ?? null) === null)
                ->count(),
        ];
    }

    /**
     * @param  array<string, mixed>  $assignment
     * @return array{0: int, 1: int, 2: int}
     */
    private function assignmentSortKey(array $assignment): array
    {
        return [
            match ($assignment['workflow'] ?? 'closed') {
                'needs_revision' => 0,
                'to_do' => 1,
                'draft' => 2,
                'returned' => ($assignment['feedbackReadAt'] ?? null) === null ? 3 : 4,
                'late' => 5,
                'submitted' => 6,
                default => 7,
            },
            $this->deadlineBucketPriority((string) ($assignment['deadlineBucket'] ?? 'no_due_date')),
            is_string($assignment['displayDate'] ?? null) ? strtotime($assignment['displayDate']) ?: PHP_INT_MAX : PHP_INT_MAX,
        ];
    }

    private function deadlineBucketPriority(string $bucket): int
    {
        return match ($bucket) {
            'overdue' => 0,
            'today' => 1,
            'tomorrow' => 2,
            'this_week' => 3,
            'later' => 4,
            'no_due_date' => 5,
            default => 6,
        };
    }

    private function assignmentWorkflow(string $submissionStatus, ?string $gradeStatus, bool $isClosed, bool $hasFeedback): string
    {
        if ($isClosed) {
            return 'closed';
        }

        if ($gradeStatus === AssignmentGradeStatus::NeedsRevision->value) {
            return 'needs_revision';
        }

        if ($submissionStatus === SubmissionStatus::Late->value) {
            return 'late';
        }

        if ($submissionStatus === SubmissionStatus::Draft->value) {
            return 'draft';
        }

        if ($hasFeedback || $submissionStatus === SubmissionStatus::Returned->value) {
            return $gradeStatus === AssignmentGradeStatus::Graded->value ? 'submitted' : 'returned';
        }

        if ($submissionStatus === 'pending') {
            return 'to_do';
        }

        if (in_array($submissionStatus, [
            SubmissionStatus::Submitted->value,
            SubmissionStatus::Resubmitted->value,
        ], true)) {
            return 'submitted';
        }

        return 'closed';
    }

    private function assignmentTaskBucket(string $workflow, ?string $displayGradeStatus, bool $hasFeedback = false): string
    {
        if ($workflow === 'closed') {
            return 'closed';
        }

        $visibleStatuses = [
            AssignmentGradeStatus::NeedsRevision->value,
            AssignmentGradeStatus::Returned->value,
            'result_available',
        ];

        if ($hasFeedback) {
            $visibleStatuses[] = AssignmentGradeStatus::Graded->value;
        }

        if (in_array($displayGradeStatus, $visibleStatuses, true)) {
            return 'results';
        }

        return match ($workflow) {
            'to_do', 'draft' => 'to_do',
            'submitted', 'late' => 'in_review',
            'returned', 'needs_revision' => 'results',
            default => 'closed',
        };
    }

    private function assignmentCardAction(ClassroomAssignment $assignment, string $submissionStatus, ?string $gradeStatus, bool $isClosed, bool $hasFeedback): string
    {
        if ($gradeStatus === AssignmentGradeStatus::NeedsRevision->value && ! $isClosed) {
            return 'revise_submission';
        }

        if ($hasFeedback) {
            return $assignment->getAttribute('source_type') === AssignmentSourceType::Quiz
                ? 'view_result'
                : 'review_feedback';
        }

        if ($submissionStatus === SubmissionStatus::Returned->value && ! $isClosed) {
            return 'revise_submission';
        }

        if ($isClosed) {
            return 'view_past_work';
        }

        if ($assignment->getAttribute('source_type') === AssignmentSourceType::Quiz && $submissionStatus === 'pending') {
            return 'start_quiz';
        }

        if ($submissionStatus === SubmissionStatus::Draft->value) {
            return 'continue_draft';
        }

        if (in_array($submissionStatus, [
            SubmissionStatus::Submitted->value,
            SubmissionStatus::Resubmitted->value,
            SubmissionStatus::Late->value,
        ], true)) {
            return 'view_submission';
        }

        return 'start_assignment';
    }

    /**
     * @return array{kind: string, date: mixed}
     */
    private function assignmentDate(ClassroomAssignment $assignment, ?Submission $submission, ?AssignmentGrade $grade, string $workflow): array
    {
        if ($workflow === 'needs_revision'
            || $grade?->getAttribute('status') === AssignmentGradeStatus::Returned) {
            return [
                'kind' => 'returned',
                'date' => $grade instanceof AssignmentGrade
                    ? $grade->getAttribute('returned_at')
                    : $submission?->getAttribute('returned_at'),
            ];
        }

        if ($grade?->getAttribute('status') === AssignmentGradeStatus::Graded) {
            return [
                'kind' => 'graded',
                'date' => $grade->getAttribute('graded_at')
                    ?? $grade->quizAttempt->score_released_at
                    ?? $grade->quizAttempt->graded_at
                    ?? $grade->quizAttempt->submitted_at
                    ?? $submission?->getAttribute('submitted_at'),
            ];
        }

        if (in_array($workflow, ['submitted', 'late'], true)) {
            return [
                'kind' => 'submitted',
                'date' => $submission?->getAttribute('submitted_at'),
            ];
        }

        if ($workflow === 'closed') {
            return [
                'kind' => 'closed',
                'date' => $assignment->getAttribute('due_at'),
            ];
        }

        return [
            'kind' => 'due',
            'date' => $assignment->getAttribute('due_at'),
        ];
    }

    private function assignmentDueStatus(ClassroomAssignment $assignment, User $learner): string
    {
        return $this->upcomingWork->bucketFor($assignment->getAttribute('due_at'), $learner);
    }

    /**
     * @return array<string, mixed>
     */
    private function assignmentDetail(User $learner, ClassroomAssignment $assignment): array
    {
        return [
            ...$this->assignmentRow($learner, $assignment),
            'description' => $assignment->description,
            'maxScore' => $assignment->max_score,
            'passScore' => $assignment->pass_score,
            'sourceType' => $this->enumValue($assignment->getAttribute('source_type')),
            'quiz' => $this->assignmentQuizSummary($assignment),
        ];
    }

    /**
     * @return array{id: string, versionId: ?string, title: ?string, description: ?string, quizType: ?string, timeLimitMinutes: ?int, attemptLimit: ?int, questionCount: int}|null
     */
    private function assignmentQuizSummary(ClassroomAssignment $assignment): ?array
    {
        if ($assignment->getAttribute('source_type') !== AssignmentSourceType::Quiz || ! is_string($assignment->source_id)) {
            return null;
        }

        $snapshot = $this->assignmentQuizSnapshot($assignment);
        $settings = data_get($snapshot, 'settings', []);
        $items = data_get($snapshot, 'items', []);

        return [
            'id' => $assignment->source_id,
            'versionId' => $assignment->source_version_id,
            'title' => $this->nullableString(data_get($snapshot, 'quiz.title')),
            'description' => $this->nullableString(data_get($snapshot, 'quiz.description')),
            'quizType' => $this->nullableString(data_get($snapshot, 'quiz.quiz_type')),
            'timeLimitMinutes' => $this->nullableInt(data_get($settings, 'time_limit_minutes')),
            'attemptLimit' => $this->nullableInt(data_get($settings, 'attempt_limit')),
            'questionCount' => is_countable($items) ? count($items) : 0,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function assignmentQuizSnapshot(ClassroomAssignment $assignment): array
    {
        $version = QuizVersion::query()
            ->where('company_id', $assignment->company_id)
            ->whereKey($assignment->source_version_id)
            ->first();

        $versionSnapshot = $version?->getAttribute('snapshot_json');

        if (is_array($versionSnapshot)) {
            return $versionSnapshot;
        }

        $snapshot = $assignment->getAttribute('source_snapshot_json');

        return is_array($snapshot) ? $snapshot : [];
    }

    private function nullableString(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }

    private function nonBlankString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function nullableInt(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function submissionDetail(Submission $submission): array
    {
        return [
            'id' => $submission->id,
            'attemptNo' => $submission->attempt_no,
            'isCurrent' => $submission->is_current,
            'status' => $this->enumValue($submission->getAttribute('status')),
            'quizAttemptId' => $submission->quiz_attempt_id,
            'bodyMd' => $submission->body_md,
            'submittedAt' => $this->dates->iso($submission->submitted_at),
            'returnedAt' => $this->dates->iso($submission->returned_at),
            'files' => $this->submissionFiles($submission),
        ];
    }

    /**
     * @return array<int, array{id: string, name: string, size: int, downloadUrl: string}>
     */
    private function submissionFiles(Submission $submission): array
    {
        return SubmissionFile::query()
            ->where('submission_id', $submission->id)
            ->with('mediaAsset:id,original_name,size_bytes')
            ->get()
            ->map(fn (SubmissionFile $sf): array => [
                'id' => $sf->media_asset_id,
                'name' => $sf->mediaAsset->original_name ?? 'unknown',
                'size' => (int) ($sf->mediaAsset->size_bytes ?? 0),
                'downloadUrl' => route('lms.media.download', $sf->media_asset_id),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function submissionHistory(User $learner, ClassroomAssignment $assignment): array
    {
        return Submission::query()
            ->where('assignment_id', $assignment->id)
            ->where('learner_id', $learner->id)
            ->orderByDesc('attempt_no')
            ->get()
            ->map(fn (Submission $submission): array => $this->submissionDetail($submission))
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function feedbackRow(AssignmentGrade $grade): array
    {
        $grade->loadMissing([
            'assignment.classroom',
            'classroom',
            'gradedBy',
            'quizAttempt.course',
            'quizAttempt.lesson',
            'returnedBy',
        ]);

        $assignment = $grade->assignment;
        $quizAttempt = $grade->quizAttempt;
        $sourceType = $assignment instanceof ClassroomAssignment
            ? (string) $this->enumValue($assignment->getAttribute('source_type'))
            : null;
        $itemType = $sourceType === AssignmentSourceType::Quiz->value || $quizAttempt instanceof QuizAttempt
            ? 'quiz'
            : 'assignment';
        [$score, $maxScore] = $this->feedbackScore($grade, $quizAttempt, $itemType);
        $scorePercent = $score !== null && $maxScore !== null && $maxScore > 0
            ? round(($score / $maxScore) * 100, 2)
            : null;
        $gradeStatus = (string) $this->enumValue($grade->getAttribute('status'));
        $displayStatus = $this->feedbackDisplayStatus($gradeStatus, $itemType, $score, $maxScore);
        $reviewer = $grade->returnedBy ?? $grade->gradedBy;
        $classroom = $grade->classroom;
        $quizReturnedAt = $quizAttempt instanceof QuizAttempt
            ? ($quizAttempt->getAttribute('score_released_at')
                ?? $quizAttempt->getAttribute('graded_at')
                ?? $quizAttempt->getAttribute('submitted_at'))
            : null;
        $returnedAt = $grade->returned_at
            ?? ($itemType === 'quiz' ? ($grade->graded_at
                ?? $quizReturnedAt) : null);

        return [
            'id' => $grade->id,
            'assignmentId' => $grade->assignment_id,
            'submissionId' => $grade->submission_id,
            'quizAttemptId' => $grade->quiz_attempt_id,
            'assignmentTitle' => $assignment?->title,
            'classroomName' => $classroom instanceof Classroom ? $classroom->name : $assignment?->classroom?->name,
            'courseTitle' => $quizAttempt?->course?->title,
            'lessonTitle' => $quizAttempt?->lesson?->title,
            'itemType' => $itemType,
            'sourceType' => $sourceType,
            'score' => $score,
            'maxScore' => $maxScore,
            'scorePercent' => $scorePercent,
            'passed' => $grade->passed,
            'status' => $displayStatus,
            'gradeStatus' => $gradeStatus,
            'feedbackKind' => $itemType === 'quiz' ? 'quiz_result' : 'teacher_feedback',
            'feedbackMd' => $grade->feedback_md,
            'reviewerName' => $reviewer?->name,
            'gradedAt' => $this->dates->iso($grade->graded_at),
            'returnedAt' => $this->dates->iso($returnedAt),
            'feedbackReadAt' => $this->dates->iso($grade->feedback_read_at),
            'action' => $this->feedbackAction($grade, $score, $itemType),
        ];
    }

    /**
     * @return Builder<AssignmentGrade>
     */
    private function feedbackQuery(User $learner): Builder
    {
        return AssignmentGrade::query()
            ->with([
                'assignment.classroom',
                'classroom',
                'gradedBy',
                'quizAttempt.course',
                'quizAttempt.lesson',
                'returnedBy',
            ])
            ->where('learner_id', $learner->id)
            ->whereIn('classroom_id', $this->visibleClassroomIds($learner))
            ->where(function (Builder $query): void {
                $query->whereIn('status', [
                    AssignmentGradeStatus::Returned,
                    AssignmentGradeStatus::NeedsRevision,
                ])->orWhere(function (Builder $q): void {
                    $q->where('status', AssignmentGradeStatus::Graded)
                        ->whereHas('assignment', function (Builder $qa): void {
                            $qa->where('source_type', 'quiz')
                                ->where(function (Builder $qb): void {
                                    $qb->whereJsonContains('source_snapshot_json->settings->show_result_policy', 'after_submit')
                                        ->orWhereNull('source_snapshot_json->settings->show_result_policy');
                                });
                        });
                });
            });
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $feedback
     * @return array<string, mixed>
     */
    private function feedbackSummary(Collection $feedback): array
    {
        $scored = $feedback->filter(fn (array $item): bool => is_numeric($item['score'] ?? null) && is_numeric($item['maxScore'] ?? null) && (float) $item['maxScore'] > 0);
        $averageScore = $scored->avg(fn (array $item): float => ((float) $item['score'] / (float) $item['maxScore']) * 100);
        $averageScorePercent = is_numeric($averageScore) ? round((float) $averageScore, 2) : null;

        return [
            'total' => $feedback->count(),
            'unread' => $feedback->whereNull('feedbackReadAt')->count(),
            'graded' => $feedback->where('status', AssignmentGradeStatus::Graded->value)->count(),
            'gradedResults' => $feedback
                ->filter(fn (array $item): bool => in_array($item['status'] ?? null, [
                    AssignmentGradeStatus::Graded->value,
                    'result_available',
                ], true))
                ->count(),
            'needsRevision' => $feedback->where('status', AssignmentGradeStatus::NeedsRevision->value)->count(),
            'assignments' => $feedback->where('itemType', 'assignment')->count(),
            'quizzes' => $feedback->where('itemType', 'quiz')->count(),
            'teacherFeedback' => $feedback->where('feedbackKind', 'teacher_feedback')->count(),
            'quizResults' => $feedback->where('feedbackKind', 'quiz_result')->count(),
            'averageScorePercent' => $averageScorePercent,
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{0: int, 1: int, 2: int}
     */
    private function feedbackSortKey(array $item): array
    {
        return [
            ($item['status'] ?? null) === AssignmentGradeStatus::NeedsRevision->value ? 0 : 1,
            ($item['feedbackReadAt'] ?? null) === null ? 0 : 1,
            -1 * (is_string($item['returnedAt'] ?? null) ? strtotime($item['returnedAt']) ?: 0 : 0),
        ];
    }

    private function feedbackAction(AssignmentGrade $grade, ?float $score, string $itemType): string
    {
        if ($grade->getAttribute('status') === AssignmentGradeStatus::NeedsRevision) {
            return 'review_and_resubmit';
        }

        if ($itemType === 'quiz') {
            return 'view_quiz_result';
        }

        return $score === null ? 'review_feedback' : 'view_grade';
    }

    private function feedbackDisplayStatus(string $gradeStatus, string $itemType, ?float $score, ?float $maxScore): string
    {
        if (
            $itemType === 'quiz'
            && $gradeStatus === AssignmentGradeStatus::Graded->value
            && ($score === null || $maxScore === null || $maxScore <= 0)
        ) {
            return 'result_available';
        }

        return $gradeStatus;
    }

    /**
     * @return array{0: ?float, 1: ?float}
     */
    private function feedbackScore(AssignmentGrade $grade, ?QuizAttempt $quizAttempt, string $itemType): array
    {
        $gradeScore = $this->nullableFloat($grade->score);
        $gradeMaxScore = $this->nullableFloat($grade->max_score);
        $attemptScore = $this->nullableFloat($quizAttempt?->score);
        $attemptMaxScore = $this->nullableFloat($quizAttempt?->max_score);

        if ($itemType === 'quiz') {
            if ($attemptScore !== null && $attemptMaxScore !== null && $attemptMaxScore > 0) {
                return [$attemptScore, $attemptMaxScore];
            }

            if ($gradeScore !== null && $gradeMaxScore !== null && $gradeMaxScore > 0) {
                return [$gradeScore, $gradeMaxScore];
            }

            return [null, null];
        }

        if ($gradeScore !== null && $gradeMaxScore !== null && $gradeMaxScore > 0) {
            return [$gradeScore, $gradeMaxScore];
        }

        return [null, null];
    }

    private function nullableFloat(mixed $value): ?float
    {
        return is_numeric($value) ? (float) $value : null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $courseRows
     * @param  array<int, string>  $classroomIds
     * @return array<int, array<string, mixed>>
     */
    private function progressByClass(User $learner, array $courseRows, array $classroomIds): array
    {
        return collect($classroomIds)
            ->map(function (string $classroomId): ?array {
                $classroom = Classroom::query()->find($classroomId);

                if (! $classroom instanceof Classroom) {
                    return null;
                }

                return [
                    'classroomId' => $classroom->id,
                    'classroomName' => $classroom->name,
                ];
            })
            ->filter()
            ->map(function (array $classroom) use ($courseRows, $learner): array {
                $rows = collect($courseRows)
                    ->where('classroomId', $classroom['classroomId'])
                    ->values();
                $completedLessons = (int) $rows->sum('completedLessons');
                $totalLessons = (int) $rows->sum('totalLessons');

                return [
                    'classroomId' => $classroom['classroomId'],
                    'classroomName' => $classroom['classroomName'],
                    'completedLessons' => $completedLessons,
                    'totalLessons' => $totalLessons,
                    'completionRate' => $totalLessons === 0 ? 0 : round($completedLessons / $totalLessons * 100, 2),
                    'pendingAssignments' => $this->pendingAssignmentCount($learner, [$classroom['classroomId']]),
                    'nextAction' => $this->nextCourseAction($rows->all()),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $classroomIds
     * @return Collection<int, ClassroomCourse>
     */
    private function activeClassroomCourses(array $classroomIds): Collection
    {
        if ($classroomIds === []) {
            return collect();
        }

        return ClassroomCourse::query()
            ->with(['classroom', 'course'])
            ->whereIn('classroom_id', $classroomIds)
            ->where('status', ClassroomCourseStatus::Active)
            ->orderBy('classroom_id')
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function progressCourseRow(User $learner, ClassroomCourse $classroomCourse): ?array
    {
        $course = $classroomCourse->course;
        $classroom = $classroomCourse->classroom;

        if (! $course instanceof Course || ! $classroom instanceof Classroom) {
            return null;
        }

        $summary = $this->progress->classroomCourseSummary($learner, $classroom, $classroomCourse);
        $nextLesson = $this->progress->nextClassroomCourseLesson($learner, $classroom, $classroomCourse);
        $action = $this->courseAction($summary, $nextLesson);
        $status = (string) $summary['status'];
        $courseCard = $this->snapshots->courseCard($classroomCourse, $course);

        return [
            'courseId' => $course->id,
            'classroomCourseId' => $classroomCourse->id,
            'courseTitle' => $courseCard['title'],
            'classroomId' => $classroom->id,
            'classroomName' => $classroom->name,
            'completedLessons' => $summary['completedLessons'],
            'totalLessons' => $summary['totalLessons'],
            'completionRate' => $summary['completionRate'],
            'status' => $status,
            'action' => $action,
            'nextLesson' => $nextLesson,
            'lastActivityAt' => $status === ProgressStatus::NotStarted->value ? null : $summary['lastActivityAt'],
            'pendingAssignments' => $this->pendingAssignmentCount($learner, [$classroom->id]),
        ];
    }

    /**
     * @param  array{completedLessons: int, totalLessons: int, completionRate: float|int, status: string, lastActivityAt: ?string}  $progress
     * @param  array<string, mixed>|null  $nextLesson
     */
    private function courseAction(array $progress, ?array $nextLesson): string
    {
        if ($progress['totalLessons'] === 0) {
            return 'view';
        }

        if ($progress['status'] === ProgressStatus::Completed->value || $nextLesson === null) {
            return 'review';
        }

        return $progress['completedLessons'] > 0 ? 'continue' : 'start';
    }

    /**
     * @param  array<int, array<string, mixed>>  $courseRows
     * @return array<string, mixed>|null
     */
    private function nextCourseAction(array $courseRows): ?array
    {
        $row = collect($courseRows)
            ->sortBy(fn (array $row): int => $this->courseActionPriority((string) $row['action']))
            ->first();

        if (! is_array($row)) {
            return null;
        }

        return [
            'type' => $row['action'],
            'courseId' => $row['courseId'],
            'classroomCourseId' => $row['classroomCourseId'],
            'courseTitle' => $row['courseTitle'],
            'classroomId' => $row['classroomId'],
            'classroomName' => $row['classroomName'],
            'lesson' => $row['nextLesson'],
        ];
    }

    private function courseActionPriority(string $action): int
    {
        return match ($action) {
            'continue' => 0,
            'start' => 1,
            'view' => 2,
            'review' => 3,
            default => 4,
        };
    }

    /**
     * @param  array<int, array<string, mixed>>  $pendingAssignments
     * @param  array<int, array<string, mixed>>  $courseRows
     * @return array<string, mixed>|null
     */
    private function nextRecommendedAction(array $pendingAssignments, array $courseRows): ?array
    {
        $assignment = $pendingAssignments[0] ?? null;

        if (is_array($assignment)) {
            return [
                'type' => 'assignment',
                'id' => $assignment['id'],
                'title' => $assignment['title'],
                'classroomName' => $assignment['classroomName'],
                'dueAt' => $assignment['dueAt'],
            ];
        }

        $courseAction = $this->nextCourseAction($courseRows);

        if ($courseAction === null) {
            return null;
        }

        return [
            'type' => 'course',
            'action' => $courseAction['type'],
            'courseId' => $courseAction['courseId'],
            'classroomCourseId' => $courseAction['classroomCourseId'],
            'courseTitle' => $courseAction['courseTitle'],
            'classroomId' => $courseAction['classroomId'],
            'classroomName' => $courseAction['classroomName'],
            'lesson' => $courseAction['lesson'],
        ];
    }

    /**
     * @return array{percent: int|null, remainingLessons: int|null}
     */
    private function nextMilestone(int $completedLessons, int $totalLessons): array
    {
        if ($totalLessons === 0) {
            return [
                'percent' => null,
                'remainingLessons' => null,
            ];
        }

        $completionRate = $completedLessons / $totalLessons * 100;

        foreach ([35, 50, 75, 100] as $milestone) {
            if ($completionRate < $milestone) {
                return [
                    'percent' => $milestone,
                    'remainingLessons' => max(0, (int) ceil($totalLessons * $milestone / 100) - $completedLessons),
                ];
            }
        }

        return [
            'percent' => 100,
            'remainingLessons' => 0,
        ];
    }

    /**
     * @param  array<int, string>  $classroomIds
     * @return array<int, array<string, mixed>>
     */
    private function pendingAssignments(User $learner, array $classroomIds, ?int $limit = null): array
    {
        if ($classroomIds === []) {
            return [];
        }

        $rows = ClassroomAssignment::query()
            ->with('classroom')
            ->whereIn('classroom_id', $classroomIds)
            ->where('status', AssignmentStatus::Published)
            ->orderByRaw('due_at IS NULL, due_at ASC')
            ->get()
            ->map(fn (ClassroomAssignment $assignment): array => $this->assignmentRow($learner, $assignment))
            ->filter(fn (array $assignment): bool => $this->isAssignmentActionable($assignment))
            ->values();

        if ($limit !== null) {
            $rows = $rows->take($limit)->values();
        }

        return $rows->all();
    }

    /**
     * @param  array<string, mixed>  $assignment
     */
    private function isAssignmentActionable(array $assignment): bool
    {
        return ($assignment['workflow'] ?? null) === 'to_do';
    }

    /**
     * @param  array<int, string>  $classroomIds
     */
    private function pendingAssignmentCount(User $learner, array $classroomIds): int
    {
        return count($this->pendingAssignments($learner, $classroomIds));
    }

    private function enumValue(mixed $value): mixed
    {
        return $value instanceof BackedEnum ? $value->value : $value;
    }

    private function quizResultVisible(ClassroomAssignment $assignment, AssignmentGrade $grade): bool
    {
        $sourceSnapshot = $assignment->getAttribute('source_snapshot_json');
        $settings = is_array($sourceSnapshot) && is_array($sourceSnapshot['settings'] ?? null)
            ? $sourceSnapshot['settings']
            : [];
        $policy = data_get($settings, 'show_result_policy', 'after_submit');

        return match ((string) $policy) {
            'after_submit' => true,
            'after_close' => $this->isQuizAfterClose($settings),
            default => false,
        };
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function isQuizAfterClose(array $settings): bool
    {
        $availableUntil = data_get($settings, 'available_until');

        if (! is_string($availableUntil) || $availableUntil === '') {
            return false;
        }

        return Carbon::parse($availableUntil)->isPast();
    }
}
