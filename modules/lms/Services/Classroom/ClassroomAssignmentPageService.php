<?php

namespace Modules\LMS\Services\Classroom;

use BackedEnum;
use Modules\Core\Support\CompanyContext;
use Modules\Core\Support\Date\DateFormatter;
use Modules\LMS\Enums\AssignmentSourceType;
use Modules\LMS\Enums\AssignmentStatus;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\QuizVersion;

class ClassroomAssignmentPageService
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
            'assignments' => ClassroomAssignment::query()
                ->where('classroom_id', $classroom->id)
                ->withCount(['submissions', 'grades'])
                ->latest('updated_at')
                ->get()
                ->map(fn (ClassroomAssignment $assignment): array => [
                    'id' => $assignment->id,
                    'title' => $assignment->title,
                    'description' => $assignment->description,
                    'sourceType' => $this->enumValue($assignment->getAttribute('source_type')),
                    'dueAt' => $this->dates->iso($assignment->due_at),
                    'maxScore' => $assignment->max_score,
                    'passScore' => $assignment->pass_score,
                    'status' => $this->enumValue($assignment->getAttribute('status')),
                    'publishedAt' => $this->dates->iso($assignment->published_at),
                    'submissionsCount' => $assignment->getAttribute('submissions_count') ?? 0,
                    'gradesCount' => $assignment->getAttribute('grades_count') ?? 0,
                ])
                ->values()
                ->all(),
            'defaults' => [
                'title' => '',
                'description' => '',
                'source_type' => AssignmentSourceType::Manual->value,
                'source_id' => '',
                'source_version_id' => '',
                'due_at' => '',
                'max_score' => '100',
                'pass_score' => '60',
            ],
            'options' => [
                'sourceTypes' => $this->enumOptions(AssignmentSourceType::cases()),
                'statuses' => $this->enumOptions(AssignmentStatus::cases()),
                'quizVersions' => $this->quizVersions(),
            ],
        ];
    }

    /**
     * @return array<int, array{id: string, quizId: string, label: string}>
     */
    private function quizVersions(): array
    {
        return QuizVersion::query()
            ->with('quiz')
            ->where('company_id', $this->companyContext->id())
            ->latest('created_at')
            ->limit(100)
            ->get()
            ->map(fn (QuizVersion $version): array => [
                'id' => $version->id,
                'quizId' => $version->quiz_id,
                'label' => sprintf(
                    '%s - v%s',
                    $version->quiz instanceof Quiz ? $version->quiz->title : $version->id,
                    (string) $version->version_no,
                ),
            ])
            ->values()
            ->all();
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

    private function ensureSameCompany(Classroom $classroom): void
    {
        abort_unless($classroom->company_id === $this->companyContext->id(), 404);
    }
}
