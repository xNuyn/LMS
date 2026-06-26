<?php

namespace Modules\LMS\Services\Classroom;

use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Core\Models\User;
use Modules\Core\Support\CompanyContext;
use Modules\Core\Support\Date\DateFormatter;
use Modules\LMS\Enums\ClassroomStatus;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\ClassroomCourse;
use Modules\LMS\Models\ClassroomMember;

class ClassroomPageService
{
    public function __construct(
        private readonly CompanyContext $companyContext,
        private readonly DateFormatter $dates,
    ) {}

    /**
     * @param  array{q: string, status: string}  $filters
     * @return array<string, mixed>
     */
    public function indexPage(User $actor, array $filters): array
    {
        $paginator = $this->filteredQuery($filters)
            ->withCount(['members', 'curriculumItems', 'assignments'])
            ->latest('updated_at')
            ->paginate(10)
            ->withQueryString();

        return [
            'classrooms' => $this->serializePaginator($paginator, $actor),
            'filters' => $filters,
            'options' => $this->options(),
            'stats' => $this->stats(),
            'can' => [
                'createClassroom' => $actor->can('create', Classroom::class),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function createPage(): array
    {
        return [
            'defaults' => $this->defaults(),
            'options' => $this->options(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function editPage(Classroom $classroom): array
    {
        $this->ensureSameCompany($classroom);

        return [
            'classroom' => $this->serializeClassroomSummary($classroom),
            'defaults' => [
                ...$this->defaults(),
                'name' => $classroom->name,
                'code' => $classroom->code,
                'description' => $classroom->description ?? '',
                'starts_at' => $this->dates->date($classroom->starts_at),
                'ends_at' => $this->dates->date($classroom->ends_at),
            ],
            'options' => $this->options(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function showPage(Classroom $classroom, User $actor): array
    {
        $this->ensureSameCompany($classroom);
        $classroom->loadCount(['members', 'curriculumItems', 'assignments']);

        return [
            'classroom' => [
                ...$this->serializeClassroomSummary($classroom),
                'description' => $classroom->description,
                'members' => ClassroomMember::query()
                    ->with('user:id,name,email')
                    ->forCurrentCompany()
                    ->where('classroom_id', $classroom->id)
                    ->latest('updated_at')
                    ->limit(8)
                    ->get()
                    ->map(fn (ClassroomMember $member): array => [
                        'id' => $member->id,
                        'userId' => $member->user_id,
                        'name' => $member->user?->name,
                        'email' => $member->user?->email,
                        'position' => $this->enumValue($member->getAttribute('position_code')),
                        'status' => $this->enumValue($member->getAttribute('status')),
                        'joinedAt' => $this->dates->iso($member->joined_at),
                    ])
                    ->values()
                    ->all(),
                'curriculum' => ClassroomCourse::query()
                    ->with(['course:id,title', 'courseRevision:id,title'])
                    ->forCurrentCompany()
                    ->where('classroom_id', $classroom->id)
                    ->orderBy('display_order')
                    ->limit(8)
                    ->get()
                    ->map(fn (ClassroomCourse $item): array => [
                        'id' => $item->id,
                        'courseId' => $item->course_id,
                        'courseRevisionId' => $item->course_revision_id,
                        'title' => $this->classroomCourseTitle($item),
                        'status' => $this->enumValue($item->getAttribute('status')),
                    ])
                    ->values()
                    ->all(),
                'assignments' => ClassroomAssignment::query()
                    ->forCurrentCompany()
                    ->where('classroom_id', $classroom->id)
                    ->latest('updated_at')
                    ->limit(8)
                    ->get()
                    ->map(fn (ClassroomAssignment $assignment): array => [
                        'id' => $assignment->id,
                        'title' => $assignment->title,
                        'status' => $this->enumValue($assignment->getAttribute('status')),
                        'dueAt' => $this->dates->iso($assignment->due_at),
                    ])
                    ->values()
                    ->all(),
            ],
            'can' => [
                'updateClassroom' => $actor->can('update', $classroom),
                'activateClassroom' => $actor->can('update', $classroom),
                'closeClassroom' => $actor->can('update', $classroom),
                'archiveClassroom' => $actor->can('archive', $classroom),
                'restoreClassroom' => $actor->can('restore', $classroom),
            ],
        ];
    }

    /**
     * @param  array{q: string, status: string}  $filters
     * @return Builder<Classroom>
     */
    private function filteredQuery(array $filters): Builder
    {
        return Classroom::query()
            ->forCurrentCompany()
            ->when($filters['q'] !== '', fn (Builder $query) => $query->where(
                fn (Builder $query) => $query
                    ->where('name', 'like', "%{$filters['q']}%")
                    ->orWhere('code', 'like', "%{$filters['q']}%"),
            ))
            ->when($filters['status'] !== 'all', fn (Builder $query) => $query->where('status', $filters['status']));
    }

    /**
     * @param  LengthAwarePaginator<int, Classroom>  $paginator
     * @return array<string, mixed>
     */
    private function serializePaginator(LengthAwarePaginator $paginator, User $actor): array
    {
        return [
            'data' => $paginator->getCollection()->map(fn (Classroom $classroom): array => [
                ...$this->serializeClassroomSummary($classroom),
                'membersCount' => $classroom->getAttribute('members_count') ?? 0,
                'curriculumItemsCount' => $classroom->getAttribute('curriculum_items_count') ?? 0,
                'assignmentsCount' => $classroom->getAttribute('assignments_count') ?? 0,
                'can' => [
                    'view' => $actor->can('view', $classroom),
                    'update' => $actor->can('update', $classroom),
                    'archive' => $actor->can('archive', $classroom),
                ],
            ])->values()->all(),
            'meta' => [
                'currentPage' => $paginator->currentPage(),
                'lastPage' => $paginator->lastPage(),
                'perPage' => $paginator->perPage(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
                'total' => $paginator->total(),
            ],
            'links' => [
                'previous' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeClassroomSummary(Classroom $classroom): array
    {
        return [
            'id' => $classroom->id,
            'name' => $classroom->name,
            'code' => $classroom->code,
            'status' => $this->enumValue($classroom->getAttribute('status')),
            'startsAt' => $this->dates->iso($classroom->starts_at),
            'endsAt' => $this->dates->iso($classroom->ends_at),
            'updatedAt' => $this->dates->iso($classroom->updated_at),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function defaults(): array
    {
        return [
            'name' => '',
            'code' => '',
            'description' => '',
            'starts_at' => '',
            'ends_at' => '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        return [
            'statuses' => collect(ClassroomStatus::cases())
                ->map(fn (ClassroomStatus $status): array => [
                    'value' => $status->value,
                    'label' => str($status->value)->replace('_', ' ')->title()->toString(),
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function stats(): array
    {
        return [
            'total' => Classroom::query()->forCurrentCompany()->count(),
            'draft' => Classroom::query()->forCurrentCompany()->where('status', ClassroomStatus::Draft)->count(),
            'active' => Classroom::query()->forCurrentCompany()->where('status', ClassroomStatus::Active)->count(),
            'closed' => Classroom::query()->forCurrentCompany()->where('status', ClassroomStatus::Closed)->count(),
        ];
    }

    private function ensureSameCompany(Classroom $classroom): void
    {
        abort_unless($classroom->company_id === $this->companyContext->id(), 404);
    }

    private function enumValue(mixed $value): mixed
    {
        return $value instanceof BackedEnum ? $value->value : $value;
    }

    private function classroomCourseTitle(ClassroomCourse $item): string
    {
        return (string) (
            data_get($item->course_snapshot_json, 'course.title')
            ?? data_get($item->course_snapshot_json, 'course_title')
            ?? data_get($item->course_snapshot_json, 'title')
            ?? data_get($item->getRelationValue('course'), 'title')
            ?? data_get($item->getRelationValue('courseRevision'), 'title')
            ?? $item->course_id
        );
    }
}
