<?php

namespace Modules\LMS\Services\Classroom;

use BackedEnum;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Core\Models\User;
use Modules\Core\Services\Audit\AuditLogger;
use Modules\Core\Support\CompanyContext;
use Modules\LMS\Enums\AssignmentSourceType;
use Modules\LMS\Enums\AssignmentStatus;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\QuizVersion;

class ClassroomAssignmentService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly CompanyContext $companyContext,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(Classroom $classroom, User $actor, array $attributes): ClassroomAssignment
    {
        $this->ensureSameCompany($classroom);
        $attributes = $this->normalizeSource($attributes);

        return DB::transaction(function () use ($actor, $attributes, $classroom): ClassroomAssignment {
            $assignment = ClassroomAssignment::query()->create([
                ...$attributes,
                'company_id' => $classroom->company_id,
                'classroom_id' => $classroom->id,
                'status' => AssignmentStatus::Draft,
                'created_by' => $actor->id,
            ]);

            $this->auditAssignment('classroom.assignment.created', $assignment, $actor);

            return $assignment;
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(ClassroomAssignment $assignment, array $attributes): ClassroomAssignment
    {
        $this->ensureSameCompanyAssignment($assignment);
        $assignment->update($this->normalizeSource($attributes));

        return $assignment->refresh();
    }

    public function publish(ClassroomAssignment $assignment, ?User $actor = null): ClassroomAssignment
    {
        $assignment = $this->transition($assignment, AssignmentStatus::Published, ['published_at' => now()]);
        $this->auditAssignment('classroom.assignment.published', $assignment, $actor);

        return $assignment;
    }

    public function close(ClassroomAssignment $assignment, ?User $actor = null): ClassroomAssignment
    {
        $assignment = $this->transition($assignment, AssignmentStatus::Closed);
        $this->auditAssignment('classroom.assignment.closed', $assignment, $actor);

        return $assignment;
    }

    public function reopen(ClassroomAssignment $assignment, ?User $actor = null): ClassroomAssignment
    {
        $assignment = $this->transition($assignment, AssignmentStatus::Published);
        $this->auditAssignment('classroom.assignment.reopened', $assignment, $actor);

        return $assignment;
    }

    public function archive(ClassroomAssignment $assignment, ?User $actor = null): ClassroomAssignment
    {
        $assignment = $this->transition($assignment, AssignmentStatus::Archived);
        $this->auditAssignment('classroom.assignment.archived', $assignment, $actor);

        return $assignment;
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function transition(ClassroomAssignment $assignment, AssignmentStatus $status, array $extra = []): ClassroomAssignment
    {
        $this->ensureSameCompanyAssignment($assignment);
        $assignment->update(['status' => $status, ...$extra]);

        return $assignment->refresh();
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function normalizeSource(array $attributes): array
    {
        $sourceType = $attributes['source_type'] ?? AssignmentSourceType::Manual->value;

        if ($sourceType !== AssignmentSourceType::Quiz->value) {
            return [
                ...$attributes,
                'source_type' => AssignmentSourceType::Manual,
                'source_id' => null,
                'source_version_id' => null,
                'source_snapshot_json' => null,
            ];
        }

        $quiz = Quiz::query()
            ->where('company_id', $this->companyContext->id())
            ->whereKey($attributes['source_id'] ?? null)
            ->first();
        $version = QuizVersion::query()
            ->where('company_id', $this->companyContext->id())
            ->whereKey($attributes['source_version_id'] ?? null)
            ->first();

        if (! $quiz instanceof Quiz || ! $version instanceof QuizVersion || $version->quiz_id !== $quiz->id) {
            throw ValidationException::withMessages([
                'source_id' => 'Select a valid quiz source and version.',
            ]);
        }

        return [
            ...$attributes,
            'source_type' => AssignmentSourceType::Quiz,
            'source_snapshot_json' => [
                'quiz' => ['id' => $quiz->id, 'title' => $quiz->title],
                'version' => ['id' => $version->id, 'version_no' => $version->version_no],
            ],
        ];
    }

    private function ensureSameCompany(Classroom $classroom): void
    {
        abort_unless($classroom->company_id === $this->companyContext->id(), 404);
    }

    private function ensureSameCompanyAssignment(ClassroomAssignment $assignment): void
    {
        abort_unless($assignment->company_id === $this->companyContext->id(), 404);
    }

    private function auditAssignment(string $event, ClassroomAssignment $assignment, ?User $actor): void
    {
        $this->audit->record('lms', $event, [
            'actor_id' => $actor?->id,
            'company_id' => $assignment->company_id,
            'classroom_id' => $assignment->classroom_id,
            'classroom_assignment_id' => $assignment->id,
            'status' => $this->enumValue($assignment->getAttribute('status')),
        ]);
    }

    private function enumValue(mixed $value): mixed
    {
        return $value instanceof BackedEnum ? $value->value : $value;
    }
}
