<?php

namespace Modules\LMS\Services\Classroom;

use BackedEnum;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Core\Models\User;
use Modules\Core\Support\CompanyContext;
use Modules\Core\Support\Date\DateFormatter;
use Modules\LMS\Enums\ClassroomCourseStatus;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Enums\CourseRevisionStatus;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomCourse;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\CourseRevision;

class ClassroomCurriculumService
{
    public function __construct(
        private readonly CompanyContext $companyContext,
        private readonly DateFormatter $dates,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function page(Classroom $classroom): array
    {
        $this->ensureSameCompany($classroom);

        return [
            'classroom' => [
                'id' => $classroom->id,
                'name' => $classroom->name,
                'code' => $classroom->code,
                'status' => $this->enumValue($classroom->getAttribute('status')),
            ],
            'curriculum' => $this->items($classroom),
            'options' => [
                'revisions' => $this->availableRevisions(),
                'statuses' => $this->enumOptions(ClassroomCourseStatus::cases()),
            ],
        ];
    }

    public function attach(Classroom $classroom, User $actor, string $courseRevisionId, ?string $startsAt, ?string $endsAt): ClassroomCourse
    {
        $this->ensureSameCompany($classroom);
        $revision = $this->publishedRevision($courseRevisionId);
        $course = $revision->course;

        if (! $course instanceof Course) {
            throw ValidationException::withMessages(['course_revision_id' => 'Course revision is invalid.']);
        }

        $exists = ClassroomCourse::query()
            ->where('classroom_id', $classroom->id)
            ->where('course_revision_id', $revision->id)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'course_revision_id' => 'This course revision is already attached to the classroom.',
            ]);
        }

        return DB::transaction(function () use ($actor, $classroom, $course, $endsAt, $revision, $startsAt): ClassroomCourse {
            $displayOrder = (int) ClassroomCourse::query()
                ->where('classroom_id', $classroom->id)
                ->max('display_order') + 1;

            return ClassroomCourse::query()->create([
                'company_id' => $classroom->company_id,
                'classroom_id' => $classroom->id,
                'course_id' => $course->id,
                'course_revision_id' => $revision->id,
                'course_snapshot_json' => $this->snapshotPayload($course, $revision),
                'display_order' => $displayOrder,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => ClassroomCourseStatus::Active,
                'created_by' => $actor->id,
            ]);
        }, 3);
    }

    /**
     * @param  array<int, array{id: string, display_order: int}>  $items
     */
    public function reorder(Classroom $classroom, array $items): void
    {
        $this->ensureSameCompany($classroom);

        DB::transaction(function () use ($classroom, $items): void {
            foreach ($items as $item) {
                ClassroomCourse::query()
                    ->where('classroom_id', $classroom->id)
                    ->whereKey($item['id'])
                    ->update(['display_order' => $item['display_order']]);
            }
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Classroom $classroom, ClassroomCourse $curriculum, array $attributes): ClassroomCourse
    {
        $this->ensureClassroomCourse($classroom, $curriculum);

        $curriculum->update($attributes);

        return $curriculum->refresh();
    }

    public function upgrade(Classroom $classroom, ClassroomCourse $curriculum, string $courseRevisionId): ClassroomCourse
    {
        $this->ensureClassroomCourse($classroom, $curriculum);
        $revision = $this->publishedRevision($courseRevisionId);
        $course = $revision->course;

        if (! $course instanceof Course || $revision->course_id !== $curriculum->course_id) {
            throw ValidationException::withMessages([
                'course_revision_id' => 'The selected revision belongs to a different course.',
            ]);
        }

        if ($revision->revision_no <= $this->currentRevisionNo($curriculum)) {
            throw ValidationException::withMessages([
                'course_revision_id' => 'Select a newer course revision.',
            ]);
        }

        $curriculum->update([
            'course_revision_id' => $revision->id,
            'course_snapshot_json' => $this->snapshotPayload($course, $revision),
        ]);

        return $curriculum->refresh();
    }

    public function remove(Classroom $classroom, ClassroomCourse $curriculum): ClassroomCourse
    {
        $this->ensureClassroomCourse($classroom, $curriculum);

        $curriculum->update(['status' => ClassroomCourseStatus::Archived]);

        return $curriculum->refresh();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function items(Classroom $classroom): array
    {
        $items = ClassroomCourse::query()
            ->with('courseRevision')
            ->where('classroom_id', $classroom->id)
            ->orderBy('display_order')
            ->get();
        $latestRevisions = CourseRevision::query()
            ->whereIn('course_id', $items->pluck('course_id')->filter()->unique())
            ->where('status', CourseRevisionStatus::Active)
            ->orderByDesc('revision_no')
            ->get()
            ->unique('course_id')
            ->keyBy('course_id');

        return $items
            ->map(function (ClassroomCourse $item) use ($latestRevisions): array {
                $currentRevisionNo = $this->currentRevisionNo($item);
                $latestRevision = $latestRevisions->get($item->course_id);
                $latestRevisionNo = $latestRevision instanceof CourseRevision ? $latestRevision->revision_no : $currentRevisionNo;
                $hasNewerRevision = $latestRevision instanceof CourseRevision && $latestRevisionNo > $currentRevisionNo;

                return [
                    'id' => $item->id,
                    'courseId' => $item->course_id,
                    'courseRevisionId' => $item->course_revision_id,
                    'title' => data_get($item->course_snapshot_json, 'course.title', $item->course_id),
                    'revisionTitle' => data_get($item->course_snapshot_json, 'revision.title'),
                    'currentRevisionNo' => $currentRevisionNo,
                    'latestRevisionNo' => $latestRevisionNo,
                    'hasNewerRevision' => $hasNewerRevision,
                    'upgradeRevisionId' => $hasNewerRevision ? $latestRevision->id : null,
                    'upgradeLabel' => $hasNewerRevision
                        ? sprintf('v%s - %s', (string) $latestRevisionNo, $latestRevision->title)
                        : null,
                    'displayOrder' => $item->display_order,
                    'startsAt' => $this->dates->date($item->starts_at),
                    'endsAt' => $this->dates->date($item->ends_at),
                    'status' => $this->enumValue($item->getAttribute('status')),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{id: string, label: string}>
     */
    private function availableRevisions(): array
    {
        return CourseRevision::query()
            ->with('course')
            ->where('company_id', $this->companyContext->id())
            ->where('status', CourseRevisionStatus::Active)
            ->whereHas('course', fn ($query) => $query->where('status', ContentStatus::Published))
            ->latest('published_at')
            ->limit(100)
            ->get()
            ->map(fn (CourseRevision $revision): array => [
                'id' => $revision->id,
                'label' => sprintf(
                    '%s - rev %s',
                    $revision->course instanceof Course ? $revision->course->title : $revision->title,
                    (string) $revision->revision_no,
                ),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshotPayload(Course $course, CourseRevision $revision): array
    {
        return [
            'course' => [
                'id' => $course->id,
                'title' => data_get($revision->snapshot_json, 'course.title', $course->title),
                'slug' => data_get($revision->snapshot_json, 'course.slug', $course->slug),
            ],
            'revision' => [
                'id' => $revision->id,
                'revision_no' => $revision->revision_no,
                'title' => $revision->title,
            ],
            'snapshot' => $revision->snapshot_json,
        ];
    }

    private function currentRevisionNo(ClassroomCourse $curriculum): int
    {
        $revision = $curriculum->getRelationValue('courseRevision');

        if ($revision instanceof CourseRevision) {
            return $revision->revision_no;
        }

        $revisionNo = CourseRevision::query()
            ->whereKey($curriculum->course_revision_id)
            ->value('revision_no');

        return is_numeric($revisionNo)
            ? (int) $revisionNo
            : (int) data_get($curriculum->course_snapshot_json, 'revision.revision_no', 0);
    }

    private function publishedRevision(string $courseRevisionId): CourseRevision
    {
        $revision = CourseRevision::query()
            ->with('course')
            ->where('company_id', $this->companyContext->id())
            ->whereKey($courseRevisionId)
            ->where('status', CourseRevisionStatus::Active)
            ->first();

        if (! $revision instanceof CourseRevision || ! ($revision->course instanceof Course)) {
            throw ValidationException::withMessages(['course_revision_id' => 'Select an active published course revision.']);
        }

        if ($revision->course->getAttribute('status') !== ContentStatus::Published) {
            throw ValidationException::withMessages(['course_revision_id' => 'Only published courses can be attached to a classroom.']);
        }

        return $revision;
    }

    private function ensureClassroomCourse(Classroom $classroom, ClassroomCourse $curriculum): void
    {
        $this->ensureSameCompany($classroom);

        abort_unless(
            $curriculum->classroom_id === $classroom->id && $curriculum->company_id === $classroom->company_id,
            404,
        );
    }

    private function ensureSameCompany(Classroom $classroom): void
    {
        abort_unless($classroom->company_id === $this->companyContext->id(), 404);
    }

    /**
     * @param  list<BackedEnum>  $cases
     * @return array<int, array{value: string|int, label: string}>
     */
    private function enumOptions(array $cases): array
    {
        return collect($cases)
            ->map(fn (BackedEnum $case): array => [
                'value' => $case->value,
                'label' => str((string) $case->value)->replace('_', ' ')->title()->toString(),
            ])
            ->values()
            ->all();
    }

    private function enumValue(mixed $value): mixed
    {
        return $value instanceof BackedEnum ? $value->value : $value;
    }
}
