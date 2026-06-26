<?php

namespace Modules\LMS\Services\Student;

use BackedEnum;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Core\Models\User;
use Modules\LMS\Enums\AssignmentSourceType;
use Modules\LMS\Enums\AssignmentStatus;
use Modules\LMS\Enums\ClassroomCourseStatus;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Enums\ClassroomStatus;
use Modules\LMS\Enums\QuestionType;
use Modules\LMS\Enums\QuizAttemptSourceType;
use Modules\LMS\Enums\QuizAttemptStatus;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\ClassroomCourse;
use Modules\LMS\Models\ClassroomMember;
use Modules\LMS\Models\Lesson;
use Modules\LMS\Models\LessonQuizBinding;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\QuizAttempt;
use Modules\LMS\Models\QuizAttemptAnswer;
use Modules\LMS\Models\QuizVersion;
use Modules\LMS\Services\Assessment\QuizScoringService;

class StudentQuizAttemptService
{
    /**
     * Allow a small grace period for in-flight save requests around expiration.
     */
    private const SAVE_AFTER_EXPIRATION_GRACE_SECONDS = 15;

    public function __construct(
        private QuizScoringService $scoring,
        private StudentAssignmentService $assignments,
        private StudentLearningService $learning,
        private StudentActivityEventService $activityEvents,
    ) {}

    public function startOrResumeForLesson(User $learner, Classroom $classroom, Lesson $lesson): QuizAttempt
    {
        $this->activeStudentMembership($learner, $classroom);
        $classroomCourse = $this->activeClassroomCourse($classroom, $lesson);
        $binding = $this->lessonQuizBinding($classroom, $lesson);
        $settings = $this->snapshotSection($binding, 'settings');
        $this->assertAvailability($settings);

        // Quiz attempt GET routes intentionally start or resume the in-progress attempt.
        return DB::transaction(function () use ($binding, $classroom, $classroomCourse, $learner, $lesson, $settings): QuizAttempt {
            $attempt = QuizAttempt::query()
                ->where('classroom_id', $classroom->id)
                ->where('lesson_id', $lesson->id)
                ->where('quiz_id', $binding->quiz_id)
                ->where('learner_id', $learner->id)
                ->where('source_type', QuizAttemptSourceType::Lesson)
                ->where('status', QuizAttemptStatus::InProgress)
                ->lockForUpdate()
                ->first();

            if ($attempt instanceof QuizAttempt) {
                return $this->refreshMalformedLessonAttemptSnapshot($attempt, $binding);
            }

            $attemptCount = $this->lockedAttemptCount($learner, $classroom, $binding);
            $this->assertAttemptLimit($binding, $attemptCount);

            return QuizAttempt::query()->create([
                'company_id' => $classroom->company_id,
                'classroom_id' => $classroom->id,
                'classroom_course_id' => $classroomCourse->id,
                'course_id' => $lesson->course_id,
                'lesson_id' => $lesson->id,
                'assignment_id' => null,
                'quiz_id' => $binding->quiz_id,
                'quiz_version_id' => $binding->quiz_version_id,
                'learner_id' => $learner->id,
                'attempt_no' => $attemptCount + 1,
                'source_type' => QuizAttemptSourceType::Lesson,
                'status' => QuizAttemptStatus::InProgress,
                'started_at' => now(),
                'expires_at' => $this->expiresAt($settings),
                'quiz_snapshot_json' => $this->quizSnapshot($binding),
                'settings_snapshot_json' => $settings,
                'question_order_json' => $this->questionOrder($binding, $settings),
                'metadata_json' => [],
            ]);
        }, 3);
    }

    public function startOrResumeForClassroomQuiz(User $learner, Classroom $classroom, Quiz $quiz): QuizAttempt
    {
        $binding = LessonQuizBinding::query()
            ->where('company_id', $classroom->company_id)
            ->where('quiz_id', $quiz->id)
            ->first();

        abort_unless($binding instanceof LessonQuizBinding, 404);

        $lesson = Lesson::query()->whereKey($binding->lesson_id)->firstOrFail();

        return $this->startOrResumeForLesson($learner, $classroom, $lesson);
    }

    public function getBackUrl(QuizAttempt $attempt): string
    {
        $backUrl = null;
        $sourceType = $this->enumValue($attempt->getAttribute('source_type'));

        if ($sourceType === QuizAttemptSourceType::Lesson->value) {
            $courseId = $attempt->getAttributes()['course_id'] ?? $attempt->lesson?->course_id;

            if ($attempt->classroom_id && $courseId) {
                $backUrl = route('lms.student.classes.courses.show', [
                    'classroom' => $attempt->classroom_id,
                    'course' => $courseId,
                ]);
            } elseif ($attempt->classroom_id) {
                $backUrl = route('lms.student.classes.show', ['classroom' => $attempt->classroom_id]);
            }
        } elseif ($sourceType === QuizAttemptSourceType::Assignment->value) {
            $courseId = $attempt->getAttributes()['course_id'] ?? null;

            if ($attempt->classroom_id && $courseId) {
                $backUrl = route('lms.student.classes.courses.show', [
                    'classroom' => $attempt->classroom_id,
                    'course' => $courseId,
                ]);
            } else {
                $backUrl = route('lms.student.assignments.index');
            }
        }

        return $backUrl ?? route('lms.student.home');
    }

    public function startOrResumeForAssignment(User $learner, ClassroomAssignment $assignment): QuizAttempt
    {
        $classroom = Classroom::query()->findOrFail($assignment->classroom_id);
        $this->activeStudentMembership($learner, $classroom);
        $this->assertAssignmentQuizOpen($assignment);

        $quizId = $this->assignmentQuizId($assignment);
        $snapshot = $this->assignmentQuizSnapshot($assignment);
        $settings = $this->snapshotSectionFromArray($snapshot, 'settings');
        $this->assertAvailability($settings);

        // Quiz attempt GET routes intentionally start or resume the in-progress attempt.
        return DB::transaction(function () use ($assignment, $classroom, $learner, $quizId, $settings, $snapshot): QuizAttempt {
            $attempt = QuizAttempt::query()
                ->where('classroom_id', $classroom->id)
                ->where('assignment_id', $assignment->id)
                ->where('quiz_id', $quizId)
                ->where('learner_id', $learner->id)
                ->where('source_type', QuizAttemptSourceType::Assignment)
                ->where('status', QuizAttemptStatus::InProgress)
                ->lockForUpdate()
                ->first();

            if ($attempt instanceof QuizAttempt) {
                return $attempt;
            }

            $attemptCount = $this->lockedAssignmentAttemptCount($learner, $assignment, $quizId);
            $this->assertAttemptLimitFromSettings($settings, $attemptCount);

            return QuizAttempt::query()->create([
                'company_id' => $assignment->company_id,
                'classroom_id' => $classroom->id,
                'classroom_course_id' => null,
                'course_id' => null,
                'lesson_id' => null,
                'assignment_id' => $assignment->id,
                'quiz_id' => $quizId,
                'quiz_version_id' => $assignment->source_version_id,
                'learner_id' => $learner->id,
                'attempt_no' => $attemptCount + 1,
                'source_type' => QuizAttemptSourceType::Assignment,
                'status' => QuizAttemptStatus::InProgress,
                'started_at' => now(),
                'expires_at' => $this->expiresAt($settings),
                'quiz_snapshot_json' => $snapshot,
                'settings_snapshot_json' => $settings,
                'question_order_json' => $this->questionOrderFromSnapshot($snapshot, $settings),
                'metadata_json' => [],
            ]);
        }, 3);
    }

    /**
     * @return array<string, mixed>
     */
    public function attemptPayload(User $learner, QuizAttempt $attempt): array
    {
        abort_unless($attempt->learner_id === $learner->id, 403);

        return [
            'attempt' => [
                'id' => $attempt->id,
                'attemptNo' => $attempt->attempt_no,
                'status' => $attempt->status,
                'expiresAt' => $attempt->expires_at,
                'lastSavedAt' => $attempt->last_saved_at,
                'questionOrder' => $attempt->question_order_json,
            ],
            'settings' => [
                'timeLimitMinutes' => $this->nullableInt(data_get($attempt->settings_snapshot_json, 'time_limit_minutes')),
                'attemptLimit' => $this->nullableInt(data_get($attempt->settings_snapshot_json, 'attempt_limit')),
            ],
            'quiz' => $this->safeQuizSnapshot($attempt),
            'answers' => $attempt->answers()
                ->orderBy('display_order')
                ->get()
                ->mapWithKeys(fn (QuizAttemptAnswer $answer): array => [
                    (string) $answer->item_id => [
                        'answer' => $answer->answer_json,
                        'isAnswered' => $answer->is_answered,
                        'saveSequence' => $answer->save_sequence,
                    ],
                ])
                ->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $answers
     */
    public function saveDraftAnswers(User $learner, QuizAttempt $attempt, array $answers, int $saveSequence): QuizAttempt
    {
        return DB::transaction(function () use ($answers, $attempt, $learner, $saveSequence): QuizAttempt {
            $lockedAttempt = QuizAttempt::query()
                ->whereKey($attempt->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertOwnInProgressAttempt($learner, $lockedAttempt);

            if ($this->isExpiredWithGracePeriod($lockedAttempt, self::SAVE_AFTER_EXPIRATION_GRACE_SECONDS)) {
                throw ValidationException::withMessages([
                    'attempt' => 'This quiz attempt has expired and answers can no longer be saved.',
                ]);
            }

            $selectedItems = $this->attemptSelectedItems($lockedAttempt);
            $this->assertKnownAnswerItems($answers, $selectedItems);

            foreach ($selectedItems as $item) {
                $itemId = (string) $item['id'];

                if (! array_key_exists($itemId, $answers)) {
                    continue;
                }

                $answer = $answers[$itemId];
                $validatedAnswer = $this->validatedAnswer($item, $answer);

                $attemptAnswer = QuizAttemptAnswer::query()
                    ->where('attempt_id', $lockedAttempt->id)
                    ->where('item_id', $itemId)
                    ->lockForUpdate()
                    ->first();

                if ($attemptAnswer !== null && $attemptAnswer->save_sequence > $saveSequence) {
                    throw ValidationException::withMessages([
                        'save_sequence' => 'Draft answers are stale.',
                    ]);
                }

                $attemptAnswer ??= new QuizAttemptAnswer([
                    'attempt_id' => $lockedAttempt->id,
                    'item_id' => $itemId,
                ]);
                $isAnswered = $this->isAnswered($validatedAnswer);

                $attemptAnswer->fill([
                    'company_id' => $lockedAttempt->company_id,
                    'quiz_id' => $lockedAttempt->quiz_id,
                    'quiz_version_id' => $lockedAttempt->quiz_version_id,
                    'question_id' => $item['question_id'] ?? null,
                    'question_version_id' => $item['question_version_id'] ?? null,
                    'section_id' => $item['section_id'] ?? null,
                    'display_order' => (int) ($item['display_order'] ?? 0),
                    'question_type' => $this->questionType($item),
                    'prompt_snapshot_json' => $this->questionSnapshot($item),
                    'answer_json' => $validatedAnswer,
                    'is_answered' => $isAnswered,
                    'answered_at' => $isAnswered ? now() : null,
                    'save_sequence' => $saveSequence,
                ])->save();
            }

            $lockedAttempt->update(['last_saved_at' => now()]);

            return $lockedAttempt->refresh();
        }, 3);
    }

    public function submitAttempt(User $learner, QuizAttempt $attempt, ?int $timeSpentSeconds = null): QuizAttempt
    {
        $submittedAttempt = DB::transaction(function () use ($attempt, $learner): QuizAttempt {
            $lockedAttempt = QuizAttempt::query()
                ->whereKey($attempt->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($lockedAttempt->learner_id === $learner->id, 403);

            if (! $this->isInProgress($lockedAttempt)) {
                if ($lockedAttempt->getAttribute('status') === QuizAttemptStatus::Submitted) {
                    if ($lockedAttempt->max_score === null) {
                        $this->createMissingAnswers($lockedAttempt);
                    }

                    return $lockedAttempt->refresh();
                }

                if (
                    $lockedAttempt->getAttribute('status') === QuizAttemptStatus::Graded
                    || $lockedAttempt->getAttribute('status') === QuizAttemptStatus::Expired
                ) {
                    return $lockedAttempt->refresh();
                }

                throw ValidationException::withMessages([
                    'attempt' => 'This quiz attempt cannot be submitted.',
                ]);
            }

            $lockedAttempt->update([
                'status' => $this->isExpired($lockedAttempt) ? QuizAttemptStatus::Expired : QuizAttemptStatus::Submitted,
                'submitted_at' => now(),
                'time_spent_seconds' => $this->resolveTimeSpentSeconds($lockedAttempt),
            ]);

            $this->createMissingAnswers($lockedAttempt);

            return $lockedAttempt->refresh();
        }, 3);

        if ($submittedAttempt->getAttribute('status') !== QuizAttemptStatus::Submitted) {
            return $submittedAttempt;
        }

        $scoredAttempt = $submittedAttempt->max_score === null
            ? $this->scoring->score($submittedAttempt)
            : $submittedAttempt->refresh();

        $this->recordAssignmentForSubmittedAttempt($learner, $scoredAttempt);
        $this->completeLessonForSubmittedAttempt($learner, $scoredAttempt);
        $this->activityEvents->recordQuizSubmitted($learner, $scoredAttempt);

        return $scoredAttempt->refresh();
    }

    private function recordAssignmentForSubmittedAttempt(User $learner, QuizAttempt $attempt): void
    {
        if (
            $attempt->getAttribute('source_type') !== QuizAttemptSourceType::Assignment
            || $attempt->getAttribute('status') === QuizAttemptStatus::Expired
            || $attempt->assignment_id === null
        ) {
            return;
        }

        $this->assignments->recordQuizAttempt($learner, $attempt);
    }

    private function completeLessonForSubmittedAttempt(User $learner, QuizAttempt $attempt): void
    {
        if (
            $attempt->getAttribute('source_type') !== QuizAttemptSourceType::Lesson
            || $attempt->getAttribute('status') === QuizAttemptStatus::Expired
            || $attempt->classroom_id === null
            || $attempt->lesson_id === null
        ) {
            return;
        }

        $classroom = Classroom::query()->find($attempt->classroom_id);
        $lesson = Lesson::query()->find($attempt->lesson_id);

        if (! $classroom instanceof Classroom || ! $lesson instanceof Lesson) {
            return;
        }

        $attributes = [];

        if ($attempt->time_spent_seconds !== null) {
            $attributes['time_spent_seconds'] = $attempt->time_spent_seconds;
        }

        $this->learning->completeLesson($learner, $classroom, $lesson, $attributes);
    }

    private function activeStudentMembership(User $learner, Classroom $classroom): ClassroomMember
    {
        abort_unless($classroom->getAttribute('status') === ClassroomStatus::Active, 403);
        abort_unless($this->classroomIsOpenForLearning($classroom), 403);

        $membership = ClassroomMember::query()
            ->where('classroom_id', $classroom->id)
            ->where('user_id', $learner->id)
            ->where('position_code', ClassroomPosition::Student)
            ->where('status', ClassroomMemberStatus::Active)
            ->first();

        abort_unless($membership instanceof ClassroomMember, 403);

        return $membership;
    }

    private function classroomIsOpenForLearning(Classroom $classroom): bool
    {
        $startsAt = $classroom->starts_at;
        if ($startsAt instanceof CarbonInterface && $startsAt->isFuture()) {
            return false;
        }

        $endsAt = $classroom->ends_at;
        if ($endsAt instanceof CarbonInterface && $endsAt->isPast()) {
            return false;
        }

        return true;
    }

    private function activeClassroomCourse(Classroom $classroom, Lesson $lesson): ClassroomCourse
    {
        $classroomCourse = ClassroomCourse::query()
            ->where('classroom_id', $classroom->id)
            ->where('course_id', $lesson->course_id)
            ->where('status', ClassroomCourseStatus::Active)
            ->first();

        abort_unless($classroomCourse instanceof ClassroomCourse, 404);

        return $classroomCourse;
    }

    private function lessonQuizBinding(Classroom $classroom, Lesson $lesson): LessonQuizBinding
    {
        $binding = LessonQuizBinding::query()
            ->where('company_id', $classroom->company_id)
            ->where('lesson_id', $lesson->id)
            ->first();

        abort_unless($binding instanceof LessonQuizBinding, 404);

        return $binding;
    }

    private function lockedAttemptCount(User $learner, Classroom $classroom, LessonQuizBinding $binding): int
    {
        $attemptIds = QuizAttempt::query()
            ->where('quiz_id', $binding->quiz_id)
            ->where('learner_id', $learner->id)
            ->where('classroom_id', $classroom->id)
            ->where('source_type', QuizAttemptSourceType::Lesson)
            ->lockForUpdate()
            ->pluck('id')
            ->all();

        return count($attemptIds);
    }

    private function assertAttemptLimit(LessonQuizBinding $binding, int $existingAttemptCount): void
    {
        $this->assertAttemptLimitFromSettings($this->snapshotSection($binding, 'settings'), $existingAttemptCount);
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function assertAttemptLimitFromSettings(array $settings, int $existingAttemptCount): void
    {
        $attemptLimit = data_get($settings, 'attempt_limit');

        if (is_numeric($attemptLimit) && $existingAttemptCount >= (int) $attemptLimit) {
            throw ValidationException::withMessages([
                'attempt' => 'Quiz attempt limit reached.',
            ]);
        }
    }

    private function lockedAssignmentAttemptCount(User $learner, ClassroomAssignment $assignment, string $quizId): int
    {
        $attemptIds = QuizAttempt::query()
            ->where('quiz_id', $quizId)
            ->where('learner_id', $learner->id)
            ->where('classroom_id', $assignment->classroom_id)
            ->where('assignment_id', $assignment->id)
            ->where('source_type', QuizAttemptSourceType::Assignment)
            ->lockForUpdate()
            ->pluck('id')
            ->all();

        return count($attemptIds);
    }

    private function assertAssignmentQuizOpen(ClassroomAssignment $assignment): void
    {
        if (
            $assignment->getAttribute('source_type') !== AssignmentSourceType::Quiz
            || $assignment->getAttribute('status') !== AssignmentStatus::Published
        ) {
            throw ValidationException::withMessages([
                'attempt' => 'This quiz assignment is not open.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function assertAvailability(array $settings): void
    {
        $availableFrom = $this->dateFromSettings($settings, 'available_from');
        $availableUntil = $this->dateFromSettings($settings, 'available_until');

        if ($availableFrom instanceof CarbonInterface && $availableFrom->isFuture()) {
            throw ValidationException::withMessages([
                'attempt' => 'Quiz is not available yet.',
            ]);
        }

        if ($availableUntil instanceof CarbonInterface && $availableUntil->isPast()) {
            throw ValidationException::withMessages([
                'attempt' => 'Quiz is no longer available.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function expiresAt(array $settings): ?CarbonInterface
    {
        $timeLimitMinutes = data_get($settings, 'time_limit_minutes');

        if (! is_numeric($timeLimitMinutes) || (float) $timeLimitMinutes <= 0) {
            return null;
        }

        return now()->addSeconds((int) ((float) $timeLimitMinutes * 60));
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function dateFromSettings(array $settings, string $key): ?CarbonInterface
    {
        $value = data_get($settings, $key);

        if ($value instanceof CarbonInterface) {
            return $value;
        }

        if (is_string($value) && $value !== '') {
            return Carbon::parse($value);
        }

        return null;
    }

    private function nullableInt(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }

    private function assertOwnInProgressAttempt(User $learner, QuizAttempt $attempt): void
    {
        abort_unless($attempt->learner_id === $learner->id, 403);

        if (! $this->isInProgress($attempt)) {
            throw ValidationException::withMessages([
                'attempt' => 'Only in-progress quiz attempts can be updated.',
            ]);
        }
    }

    private function isInProgress(QuizAttempt $attempt): bool
    {
        return $attempt->getAttribute('status') === QuizAttemptStatus::InProgress;
    }

    private function isExpired(QuizAttempt $attempt): bool
    {
        $expiresAt = $attempt->getAttribute('expires_at');

        if ($expiresAt instanceof CarbonInterface) {
            return $expiresAt->isPast();
        }

        return is_string($expiresAt) && $expiresAt !== '' && Carbon::parse($expiresAt)->isPast();
    }

    private function isExpiredWithGracePeriod(QuizAttempt $attempt, int $graceSeconds = self::SAVE_AFTER_EXPIRATION_GRACE_SECONDS): bool
    {
        $expiresAt = $attempt->getAttribute('expires_at');

        if ($expiresAt === null || $expiresAt === '') {
            return false;
        }

        $expirationTime = $expiresAt instanceof CarbonInterface
            ? $expiresAt
            : Carbon::parse($expiresAt);

        return $expirationTime->copy()->addSeconds($graceSeconds)->isPast();
    }

    private function assignmentQuizId(ClassroomAssignment $assignment): string
    {
        $quizId = $assignment->source_id;

        abort_unless(is_string($quizId) && $quizId !== '', 404);

        return $quizId;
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

    /**
     * @return array<string, mixed>
     */
    private function quizSnapshot(LessonQuizBinding $binding): array
    {
        $versionSnapshot = $binding->quizVersion?->getAttribute('snapshot_json');

        if (is_array($versionSnapshot)) {
            return $versionSnapshot;
        }

        $bindingSnapshot = $binding->getAttribute('quiz_snapshot_json');

        return is_array($bindingSnapshot) ? $bindingSnapshot : [];
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshotSection(LessonQuizBinding $binding, string $key): array
    {
        return $this->snapshotSectionFromArray($this->quizSnapshot($binding), $key);
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return array<string, mixed>
     */
    private function snapshotSectionFromArray(array $snapshot, string $key): array
    {
        $section = $snapshot[$key] ?? [];

        return is_array($section) ? $section : [];
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return list<string>
     */
    private function questionOrder(LessonQuizBinding $binding, array $settings): array
    {
        return $this->questionOrderFromSnapshot($this->quizSnapshot($binding), $settings);
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @param  array<string, mixed>  $settings
     * @return list<string>
     */
    private function questionOrderFromSnapshot(array $snapshot, array $settings): array
    {
        $items = $this->selectedItemsFromSnapshot($snapshot);

        if ((bool) ($settings['randomize_sections'] ?? false)) {
            $items = collect($items)
                ->groupBy(static fn (array $item): string => (string) ($item['section_id'] ?? '__unsectioned'))
                ->shuffle()
                ->flatMap(function ($sectionItems) use ($settings) {
                    $sectionItems = collect($sectionItems)->values();

                    return (bool) ($settings['shuffle_questions'] ?? false)
                        ? $sectionItems->shuffle()
                        : $sectionItems;
                })
                ->values()
                ->all();
        } elseif ((bool) ($settings['shuffle_questions'] ?? false)) {
            $items = collect($items)->shuffle()->values()->all();
        }

        /** @var list<string> $order */
        $order = collect($items)
            ->pluck('id')
            ->filter()
            ->map(static fn (mixed $id): string => (string) $id)
            ->values()
            ->all();

        return $order;
    }

    private function refreshMalformedLessonAttemptSnapshot(QuizAttempt $attempt, LessonQuizBinding $binding): QuizAttempt
    {
        $snapshot = $this->quizSnapshot($binding);
        $settings = $this->snapshotSectionFromArray($snapshot, 'settings');
        $questionOrder = $this->questionOrderFromSnapshot($snapshot, $settings);

        if (! $this->attemptNeedsSnapshotRefresh($attempt, $snapshot, $questionOrder)) {
            return $attempt;
        }

        $attempt->update([
            'quiz_version_id' => $binding->quiz_version_id,
            'quiz_snapshot_json' => $snapshot,
            'settings_snapshot_json' => $settings,
            'question_order_json' => $questionOrder,
        ]);

        return $attempt->refresh();
    }

    /**
     * @param  array<string, mixed>  $freshSnapshot
     * @param  list<string>  $freshQuestionOrder
     */
    private function attemptNeedsSnapshotRefresh(QuizAttempt $attempt, array $freshSnapshot, array $freshQuestionOrder): bool
    {
        if ($freshQuestionOrder === [] || $this->selectedItemsFromSnapshot($freshSnapshot) === []) {
            return false;
        }

        $attemptSnapshot = $attempt->getAttribute('quiz_snapshot_json');
        $attemptQuestionOrder = $attempt->getAttribute('question_order_json');

        if (! is_array($attemptSnapshot)) {
            return true;
        }

        return $this->selectedItemsFromSnapshot($attemptSnapshot) === []
            || ! is_array($attemptQuestionOrder)
            || $attemptQuestionOrder === [];
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return list<array<string, mixed>>
     */
    private function selectedItemsFromSnapshot(array $snapshot): array
    {
        $sectionOrders = collect($this->snapshotSectionFromArray($snapshot, 'sections'))
            ->filter(static fn (mixed $section): bool => is_array($section) && isset($section['id']))
            ->mapWithKeys(static fn (array $section): array => [
                (string) $section['id'] => (int) ($section['display_order'] ?? 0),
            ]);

        /** @var list<array<string, mixed>> $items */
        $items = collect($this->snapshotSectionFromArray($snapshot, 'items'))
            ->filter(static fn (mixed $item): bool => is_array($item) && isset($item['id']))
            ->sortBy(static fn (array $item): string => sprintf(
                '%010d-%010d-%s',
                ($item['section_id'] ?? null) === null
                    ? 999999999
                    : (int) ($sectionOrders[(string) $item['section_id']] ?? 999999999),
                (int) ($item['display_order'] ?? 0),
                (string) $item['id'],
            ))
            ->values()
            ->all();

        return $items;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function attemptSelectedItems(QuizAttempt $attempt): array
    {
        $snapshot = $attempt->getAttribute('quiz_snapshot_json');
        $items = is_array($snapshot) ? ($snapshot['items'] ?? []) : [];

        if (! is_array($items)) {
            return [];
        }

        /** @var list<array<string, mixed>> $selected */
        $selected = collect($items)
            ->filter(static fn (mixed $item): bool => is_array($item) && isset($item['id']))
            ->sortBy(static fn (array $item): int => (int) ($item['display_order'] ?? 0))
            ->values()
            ->all();

        return $selected;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function questionSnapshot(array $item): array
    {
        $snapshot = $item['question_snapshot'] ?? [];

        return is_array($snapshot) ? $snapshot : [];
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function questionType(array $item): string
    {
        return (string) data_get($this->questionSnapshot($item), 'question_type', 'unknown');
    }

    /**
     * @return array<string, mixed>
     */
    private function safeQuizSnapshot(QuizAttempt $attempt): array
    {
        $snapshot = $attempt->getAttribute('quiz_snapshot_json');

        if (! is_array($snapshot)) {
            return [];
        }

        $items = $snapshot['items'] ?? [];

        if (is_array($items)) {
            $snapshot['items'] = array_map(function (mixed $item): mixed {
                if (! is_array($item)) {
                    return $item;
                }

                if (isset($item['question_snapshot']) && is_array($item['question_snapshot'])) {
                    unset($item['question_snapshot']['correct_answer_json'], $item['question_snapshot']['explanation_md']);
                }

                return $item;
            }, $items);
        }

        return $snapshot;
    }

    /**
     * @param  array<string, mixed>  $answers
     * @param  list<array<string, mixed>>  $selectedItems
     */
    private function assertKnownAnswerItems(array $answers, array $selectedItems): void
    {
        $selectedItemIds = array_map(static fn (array $item): string => (string) $item['id'], $selectedItems);

        foreach (array_keys($answers) as $answerItemId) {
            if (! in_array((string) $answerItemId, $selectedItemIds, true)) {
                throw ValidationException::withMessages([
                    'answers' => 'Answer payload contains a question that is not part of this attempt.',
                ]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>|null
     */
    private function validatedAnswer(array $item, mixed $answer): ?array
    {
        if (! $this->isAnswered($answer)) {
            return null;
        }

        if (! is_array($answer)) {
            throw ValidationException::withMessages([
                'answers' => 'Answer payload shape does not match the question type.',
            ]);
        }

        return match (QuestionType::tryFrom($this->questionType($item))) {
            QuestionType::SingleChoice, QuestionType::Listening => $this->choiceAnswer($item, $answer),
            QuestionType::MultipleChoice => $this->multipleChoiceAnswer($item, $answer),
            QuestionType::TrueFalse => $this->trueFalseAnswer($answer),
            QuestionType::ShortAnswer, QuestionType::Essay => $this->textAnswer($answer),
            QuestionType::FillBlank => $this->fillBlankAnswer($answer),
            QuestionType::Matching => $this->matchingAnswer($answer),
            QuestionType::Ordering => $this->orderingAnswer($item, $answer),
            QuestionType::Numeric => $this->numericAnswer($answer),
            QuestionType::AudioResponse, QuestionType::FileUpload => $this->attachmentAnswer($answer),
            default => throw ValidationException::withMessages([
                'answers' => 'Unsupported question type.',
            ]),
        };
    }

    private function createMissingAnswers(QuizAttempt $attempt): void
    {
        $selectedItems = $this->attemptSelectedItems($attempt);
        $existingItemIds = $attempt->answers()->pluck('item_id')->all();

        foreach ($selectedItems as $item) {
            $itemId = (string) $item['id'];

            if (in_array($itemId, $existingItemIds, true)) {
                continue;
            }

            QuizAttemptAnswer::query()->create([
                'attempt_id' => $attempt->id,
                'item_id' => $itemId,
                'company_id' => $attempt->company_id,
                'quiz_id' => $attempt->quiz_id,
                'quiz_version_id' => $attempt->quiz_version_id,
                'question_id' => $item['question_id'] ?? null,
                'question_version_id' => $item['question_version_id'] ?? null,
                'section_id' => $item['section_id'] ?? null,
                'display_order' => (int) ($item['display_order'] ?? 0),
                'question_type' => $this->questionType($item),
                'prompt_snapshot_json' => $this->questionSnapshot($item),
                'answer_json' => null,
                'is_answered' => false,
                'answered_at' => null,
                'save_sequence' => 0,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  array<string, mixed>  $answer
     * @return array{key: string}
     */
    private function choiceAnswer(array $item, array $answer): array
    {
        $key = $answer['key'] ?? null;

        if (! is_string($key) || $key === '') {
            throw ValidationException::withMessages([
                'answers' => 'Choice answers require a selected key.',
            ]);
        }

        $this->assertChoiceKeys($item, [$key]);

        return ['key' => $key];
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  array<string, mixed>  $answer
     * @return array{keys: list<string>}
     */
    private function multipleChoiceAnswer(array $item, array $answer): array
    {
        $keys = $answer['keys'] ?? null;

        if (! is_array($keys) || ! array_is_list($keys)) {
            throw ValidationException::withMessages([
                'answers' => 'Multiple choice answers require a list of selected keys.',
            ]);
        }

        $selectedKeys = [];

        foreach ($keys as $key) {
            if (! is_string($key) || $key === '') {
                throw ValidationException::withMessages([
                    'answers' => 'Multiple choice answers require string keys.',
                ]);
            }

            $selectedKeys[] = $key;
        }

        $selectedKeys = array_values(array_unique($selectedKeys));
        $this->assertChoiceKeys($item, $selectedKeys);

        return ['keys' => $selectedKeys];
    }

    /**
     * @param  array<string, mixed>  $answer
     * @return array{value: bool}
     */
    private function trueFalseAnswer(array $answer): array
    {
        if (! array_key_exists('value', $answer) || ! is_bool($answer['value'])) {
            throw ValidationException::withMessages([
                'answers' => 'True/false answers require a boolean value.',
            ]);
        }

        return ['value' => $answer['value']];
    }

    /**
     * @param  array<string, mixed>  $answer
     * @return array{text: string}
     */
    private function textAnswer(array $answer): array
    {
        if (! array_key_exists('text', $answer) || ! is_string($answer['text'])) {
            throw ValidationException::withMessages([
                'answers' => 'Text answers require text.',
            ]);
        }

        return ['text' => $answer['text']];
    }

    /**
     * @param  array<string, mixed>  $answer
     * @return array{text: string}|array{values: list<string>}
     */
    private function fillBlankAnswer(array $answer): array
    {
        if (array_key_exists('text', $answer) && is_string($answer['text'])) {
            return ['text' => $answer['text']];
        }

        $values = $answer['values'] ?? null;

        if (! is_array($values) || ! array_is_list($values)) {
            throw ValidationException::withMessages([
                'answers' => 'Fill blank answers require text or a list of values.',
            ]);
        }

        foreach ($values as $value) {
            if (! is_string($value)) {
                throw ValidationException::withMessages([
                    'answers' => 'Fill blank answer values must be strings.',
                ]);
            }
        }

        /** @var list<string> $values */
        return ['values' => $values];
    }

    /**
     * @param  array<string, mixed>  $answer
     * @return array{pairs: list<array{left: string, right: string}>}
     */
    private function matchingAnswer(array $answer): array
    {
        $pairs = $answer['pairs'] ?? null;

        if (! is_array($pairs) || ! array_is_list($pairs)) {
            throw ValidationException::withMessages([
                'answers' => 'Matching answers require a list of pairs.',
            ]);
        }

        $validatedPairs = [];

        foreach ($pairs as $pair) {
            if (! is_array($pair) || ! is_string($pair['left'] ?? null) || ! is_string($pair['right'] ?? null)) {
                throw ValidationException::withMessages([
                    'answers' => 'Matching answer pairs require left and right keys.',
                ]);
            }

            $validatedPairs[] = [
                'left' => $pair['left'],
                'right' => $pair['right'],
            ];
        }

        return ['pairs' => $validatedPairs];
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  array<string, mixed>  $answer
     * @return array{order: list<string>}
     */
    private function orderingAnswer(array $item, array $answer): array
    {
        $order = $answer['order'] ?? null;

        if (! is_array($order) || ! array_is_list($order)) {
            throw ValidationException::withMessages([
                'answers' => 'Ordering answers require a list of keys.',
            ]);
        }

        $orderedKeys = [];

        foreach ($order as $key) {
            if (! is_string($key) || $key === '') {
                throw ValidationException::withMessages([
                    'answers' => 'Ordering answers require string keys.',
                ]);
            }

            $orderedKeys[] = $key;
        }

        $this->assertChoiceKeys($item, $orderedKeys);

        return ['order' => $orderedKeys];
    }

    /**
     * @param  array<string, mixed>  $answer
     * @return array{value: int|float}
     */
    private function numericAnswer(array $answer): array
    {
        $value = $answer['value'] ?? null;

        if (! is_int($value) && ! is_float($value) && (! is_string($value) || ! is_numeric($value))) {
            throw ValidationException::withMessages([
                'answers' => 'Numeric answers require a numeric value.',
            ]);
        }

        return ['value' => is_string($value) ? (float) $value : $value];
    }

    /**
     * @param  array<string, mixed>  $answer
     * @return array{attachment_id: string}
     */
    private function attachmentAnswer(array $answer): array
    {
        $attachmentId = $answer['attachment_id'] ?? null;

        if (! is_string($attachmentId) || $attachmentId === '') {
            throw ValidationException::withMessages([
                'answers' => 'Attachment answers require an attachment id.',
            ]);
        }

        return ['attachment_id' => $attachmentId];
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  list<string>  $selectedKeys
     */
    private function assertChoiceKeys(array $item, array $selectedKeys): void
    {
        $choiceKeys = $this->choiceKeys($item);

        if ($choiceKeys === []) {
            return;
        }

        foreach ($selectedKeys as $selectedKey) {
            if (! in_array($selectedKey, $choiceKeys, true)) {
                throw ValidationException::withMessages([
                    'answers' => 'Selected answer key is not available for this question.',
                ]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $item
     * @return list<string>
     */
    private function choiceKeys(array $item): array
    {
        $choices = data_get($this->questionSnapshot($item), 'choices_json', []);

        if (! is_array($choices)) {
            return [];
        }

        $keys = [];

        foreach ($choices as $choice) {
            if (is_array($choice) && is_string($choice['key'] ?? null)) {
                $keys[] = $choice['key'];
            }
        }

        return $keys;
    }

    private function resolveTimeSpentSeconds(QuizAttempt $attempt): ?int
    {
        $startedAt = $attempt->getAttribute('started_at');

        if (! $startedAt instanceof CarbonInterface) {
            return null;
        }

        $serverNow = now();
        $expiresAtRaw = $attempt->getAttribute('expires_at');

        $expiresAt = null;
        if ($expiresAtRaw instanceof CarbonInterface) {
            $expiresAt = $expiresAtRaw;
        } elseif (is_string($expiresAtRaw) && trim($expiresAtRaw) !== '') {
            try {
                $expiresAt = Carbon::parse($expiresAtRaw);
            } catch (\Throwable) {
                $expiresAt = null;
            }
        }

        $effectiveEndAt = ($expiresAt instanceof CarbonInterface && $expiresAt->isBefore($serverNow))
            ? $expiresAt
            : $serverNow;

        if ($effectiveEndAt->lessThanOrEqualTo($startedAt)) {
            return 0;
        }

        return max(0, (int) $startedAt->diffInSeconds($effectiveEndAt));
    }

    private function isAnswered(mixed $answer): bool
    {
        if ($answer === null) {
            return false;
        }

        if (is_string($answer)) {
            return trim($answer) !== '';
        }

        if (is_array($answer)) {
            foreach ($answer as $value) {
                if ($this->isAnswered($value)) {
                    return true;
                }
            }

            return false;
        }

        return true;
    }

    private function enumValue(mixed $value): mixed
    {
        return $value instanceof BackedEnum ? $value->value : $value;
    }
}
