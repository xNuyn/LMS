<?php

namespace Modules\LMS\Services\Reporting;

use Illuminate\Support\Facades\DB;
use Modules\Core\Models\User;
use Modules\Core\Support\Date\DateFormatter;
use Modules\Core\Support\Uuid\Uuid7;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\ClassroomMember;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\Progress;
use Modules\LMS\Models\Submission;

class OrganizationReportingService
{
    public function __construct(private readonly DateFormatter $dates) {}

    /**
     * @return array<string, mixed>
     */
    public function page(User $actor, string $report = 'overview'): array
    {
        $companyId = $this->companyId($actor);
        $payload = [
            'summary' => [
                'classrooms' => Classroom::query()->where('company_id', $companyId)->count(),
                'courses' => Course::query()->where('company_id', $companyId)->count(),
                'learners' => ClassroomMember::query()->where('company_id', $companyId)->where('position_code', 'student')->distinct('user_id')->count('user_id'),
                'submissions' => Submission::query()->where('company_id', $companyId)->count(),
                'returnedGrades' => AssignmentGrade::query()->where('company_id', $companyId)->where('status', 'returned')->count(),
            ],
            'classes' => $this->classroomRows($companyId),
            'courses' => $this->courseRows($companyId),
            'learners' => $this->learnerRows($companyId),
            'assignments' => $this->assignmentRows($companyId),
            'engagement' => $this->engagementRows($companyId),
        ];

        return [
            'report' => $report,
            'payload' => $payload,
            'snapshots' => DB::table('lms_report_snapshots')
                ->where('company_id', $companyId)
                ->orderByDesc('created_at')
                ->limit(10)
                ->get()
                ->map(fn (object $snapshot): array => [
                    'id' => $snapshot->id,
                    'reportType' => $snapshot->report_type,
                    'status' => $snapshot->status,
                    'generatedAt' => $this->dates->iso($snapshot->generated_at),
                ])
                ->values()
                ->all(),
        ];
    }

    public function export(User $actor, string $report): string
    {
        $companyId = $this->companyId($actor);
        $snapshotId = Uuid7::new();

        DB::table('lms_report_snapshots')->insert([
            'id' => $snapshotId,
            'company_id' => $companyId,
            'report_type' => $report,
            'filters_json' => json_encode(['report' => $report]),
            'snapshot_json' => json_encode($this->page($actor, $report)['payload']),
            'status' => 'ready',
            'created_by' => $actor->id,
            'generated_at' => now(),
            'expires_at' => now()->addDays(30),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $snapshotId;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function classroomRows(string $companyId): array
    {
        return array_values(Classroom::query()
            ->where('company_id', $companyId)
            ->orderBy('name')
            ->get()
            ->map(fn (Classroom $classroom): array => [
                'id' => $classroom->id,
                'name' => $classroom->name,
                'learnerCount' => ClassroomMember::query()->where('classroom_id', $classroom->id)->where('position_code', 'student')->count(),
                'completionRate' => (float) (Progress::query()->where('classroom_id', $classroom->id)->avg('progress_percent') ?? 0),
                'submissionCount' => Submission::query()->where('classroom_id', $classroom->id)->count(),
            ])
            ->values()
            ->all());
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function courseRows(string $companyId): array
    {
        return array_values(Course::query()
            ->where('company_id', $companyId)
            ->orderBy('title')
            ->get()
            ->map(fn (Course $course): array => [
                'id' => $course->id,
                'title' => $course->title,
                'completionRate' => (float) (Progress::query()->where('course_id', $course->id)->avg('progress_percent') ?? 0),
                'learnerCount' => Progress::query()->where('course_id', $course->id)->distinct('user_id')->count('user_id'),
            ])
            ->values()
            ->all());
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function learnerRows(string $companyId): array
    {
        return array_values(Progress::query()
            ->where('company_id', $companyId)
            ->orderByDesc('last_activity_at')
            ->get()
            ->map(function (Progress $progress): array {
                $learner = $this->userById($progress->user_id);

                return [
                    'id' => $progress->id,
                    'learnerName' => $learner?->name,
                    'learnerEmail' => $learner?->email,
                    'progressPercent' => $progress->progress_percent,
                    'lastActivityAt' => $this->dates->iso($progress->last_activity_at),
                ];
            })
            ->values()
            ->all());
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function assignmentRows(string $companyId): array
    {
        return array_values(ClassroomAssignment::query()
            ->where('company_id', $companyId)
            ->orderByDesc('due_at')
            ->get()
            ->map(fn (ClassroomAssignment $assignment): array => [
                'id' => $assignment->id,
                'title' => $assignment->title,
                'submissionCount' => Submission::query()->where('assignment_id', $assignment->id)->count(),
                'gradedCount' => AssignmentGrade::query()->where('assignment_id', $assignment->id)->whereIn('status', ['graded', 'returned'])->count(),
            ])
            ->values()
            ->all());
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function engagementRows(string $companyId): array
    {
        return array_values(DB::table('lms_learner_engagement_summaries')
            ->where('company_id', $companyId)
            ->orderByDesc('risk_level')
            ->get()
            ->map(fn (object $summary): array => [
                'id' => $summary->id,
                'learnerName' => $this->userById($summary->user_id)?->name,
                'riskLevel' => $summary->risk_level,
                'participationScore' => $summary->participation_score,
            ])
            ->values()
            ->all());
    }

    private function companyId(User $actor): string
    {
        abort_unless(is_string($actor->company_id), 403);

        return $actor->company_id;
    }

    private function userById(mixed $userId): ?User
    {
        return is_string($userId) ? User::query()->whereKey($userId)->first() : null;
    }
}
