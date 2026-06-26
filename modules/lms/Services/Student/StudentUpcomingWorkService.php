<?php

namespace Modules\LMS\Services\Student;

use BackedEnum;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Modules\Core\Models\User;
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
use Modules\LMS\Models\Submission;

class StudentUpcomingWorkService
{
    public function __construct(
        private readonly DateFormatter $dates,
    ) {}

    /**
     * @return array{items: array<int, array<string, mixed>>, summary: array<string, int>, timezone: string}
     */
    public function forLearner(User $learner, int $limit = 5): array
    {
        $items = $this->rows($learner)
            ->sortBy(fn (array $item): array => $this->sortKey($item))
            ->values();

        return [
            'items' => $items->take($limit)->values()->all(),
            'summary' => $this->summary($items),
            'timezone' => $this->timezone($learner),
        ];
    }

    public function bucketFor(mixed $dueAt, User $learner): string
    {
        $due = $this->dueAt($dueAt, $learner);

        if (! $due instanceof Carbon) {
            return 'no_due_date';
        }

        $now = now($this->timezone($learner));
        $todayStart = $now->copy()->startOfDay();
        $tomorrowStart = $todayStart->copy()->addDay();
        $dayAfterTomorrowStart = $tomorrowStart->copy()->addDay();

        if ($due->lt($now)) {
            return 'overdue';
        }

        if ($due->lt($tomorrowStart)) {
            return 'today';
        }

        if ($due->lt($dayAfterTomorrowStart)) {
            return 'tomorrow';
        }

        if ($due->lte($todayStart->copy()->endOfWeek())) {
            return 'this_week';
        }

        return 'later';
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function rows(User $learner): Collection
    {
        $classroomIds = $this->activeClassroomIds($learner);

        if ($classroomIds === []) {
            /** @var Collection<int, array<string, mixed>> $empty */
            $empty = collect();

            return $empty;
        }

        $assignments = ClassroomAssignment::query()
            ->with('classroom')
            ->whereIn('classroom_id', $classroomIds)
            ->where('status', AssignmentStatus::Published)
            ->get();
        $submissions = Submission::query()
            ->where('learner_id', $learner->id)
            ->where('is_current', true)
            ->whereIn('assignment_id', $assignments->pluck('id')->all())
            ->get()
            ->keyBy('assignment_id');
        $grades = AssignmentGrade::query()
            ->where('learner_id', $learner->id)
            ->whereIn('assignment_id', $assignments->pluck('id')->all())
            ->get()
            ->keyBy('assignment_id');

        /** @var Collection<int, array<string, mixed>> $rows */
        $rows = $assignments
            ->map(fn (ClassroomAssignment $assignment): ?array => $this->row(
                $learner,
                $assignment,
                $submissions->get($assignment->id),
                $grades->get($assignment->id),
            ))
            ->filter()
            ->values();

        return $rows;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function row(User $learner, ClassroomAssignment $assignment, ?Submission $submission, ?AssignmentGrade $grade): ?array
    {
        $submissionStatus = $submission instanceof Submission
            ? (string) $this->enumValue($submission->getAttribute('status'))
            : 'pending';
        $gradeStatus = $grade instanceof AssignmentGrade
            ? (string) $this->enumValue($grade->getAttribute('status'))
            : null;
        $workflow = $this->workflow($submissionStatus, $gradeStatus);

        if ($workflow === null) {
            return null;
        }

        $dueAt = $this->dueAt($assignment->getAttribute('due_at'), $learner);
        $bucket = $this->bucketFor($assignment->getAttribute('due_at'), $learner);
        $sourceType = (string) $this->enumValue($assignment->getAttribute('source_type'));
        $classroom = $assignment->classroom;

        return [
            'id' => $assignment->id,
            'itemType' => $sourceType === AssignmentSourceType::Quiz->value ? 'quiz' : 'assignment',
            'title' => $assignment->title,
            'classroomName' => $classroom instanceof Classroom ? $classroom->name : null,
            'sourceType' => $sourceType,
            'submissionStatus' => $submissionStatus,
            'workflow' => $workflow,
            'deadlineBucket' => $bucket,
            'dueAt' => $this->dates->iso($dueAt),
            'action' => $this->action($assignment, $workflow),
        ];
    }

    private function workflow(string $submissionStatus, ?string $gradeStatus): ?string
    {
        if ($gradeStatus === AssignmentGradeStatus::NeedsRevision->value) {
            return 'needs_revision';
        }

        return match ($submissionStatus) {
            'pending' => 'to_do',
            SubmissionStatus::Draft->value => 'draft',
            default => null,
        };
    }

    private function action(ClassroomAssignment $assignment, string $workflow): string
    {
        if ($workflow === 'needs_revision') {
            return 'resubmit_assignment';
        }

        if ($workflow === 'draft') {
            return 'continue_draft';
        }

        return $this->enumValue($assignment->getAttribute('source_type')) === AssignmentSourceType::Quiz->value
            ? 'start_quiz'
            : 'open_assignment';
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $items
     * @return array<string, int>
     */
    private function summary(Collection $items): array
    {
        return [
            'total' => $items->count(),
            'overdue' => $items->where('deadlineBucket', 'overdue')->count(),
            'today' => $items->where('deadlineBucket', 'today')->count(),
            'tomorrow' => $items->where('deadlineBucket', 'tomorrow')->count(),
            'thisWeek' => $items->where('deadlineBucket', 'this_week')->count(),
            'later' => $items->where('deadlineBucket', 'later')->count(),
            'noDueDate' => $items->where('deadlineBucket', 'no_due_date')->count(),
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{0: int, 1: int, 2: int}
     */
    private function sortKey(array $item): array
    {
        return [
            $this->bucketPriority((string) $item['deadlineBucket']),
            match ($item['workflow'] ?? 'to_do') {
                'needs_revision' => 0,
                'draft' => 1,
                default => 2,
            },
            is_string($item['dueAt'] ?? null) ? strtotime($item['dueAt']) ?: PHP_INT_MAX : PHP_INT_MAX,
        ];
    }

    private function bucketPriority(string $bucket): int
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
            ->all();
    }

    private function dueAt(mixed $dueAt, User $learner): ?Carbon
    {
        if (! $dueAt instanceof CarbonInterface && ! is_string($dueAt)) {
            return null;
        }

        return Carbon::parse($dueAt)->setTimezone($this->timezone($learner));
    }

    private function timezone(User $learner): string
    {
        return $learner->timezone ?: config('app.timezone', 'UTC');
    }

    private function enumValue(mixed $value): mixed
    {
        return $value instanceof BackedEnum ? $value->value : $value;
    }
}
