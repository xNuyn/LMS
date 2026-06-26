<?php

namespace Modules\LMS\Services\Engagement;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Core\Models\User;
use Modules\Core\Services\Audit\AuditLogger;
use Modules\Core\Support\Date\DateFormatter;
use Modules\Core\Support\Uuid\Uuid7;
use Modules\LMS\Enums\AssignmentGradeStatus;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomMember;
use Modules\LMS\Models\Progress;
use Modules\LMS\Models\Submission;

class EngagementService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly DateFormatter $dates,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function page(User $actor): array
    {
        $classroomIds = $this->classroomIds($actor);
        $this->refreshSummaries($classroomIds);

        return [
            'checkins' => DB::table('lms_checkins')->whereIn('classroom_id', $classroomIds)->latest('created_at')->get()->map(fn (object $checkin): array => [
                'id' => $checkin->id,
                'title' => $checkin->title,
                'status' => $checkin->status,
                'opensAt' => $this->dates->iso($checkin->opens_at),
                'closesAt' => $this->dates->iso($checkin->closes_at),
                'responsesCount' => DB::table('lms_checkin_responses')->where('checkin_id', $checkin->id)->count(),
            ])->values()->all(),
            'summaries' => DB::table('lms_learner_engagement_summaries')->whereIn('classroom_id', $classroomIds)->orderByDesc('risk_level')->get()->map(fn (object $summary): array => [
                'id' => $summary->id,
                'classroomId' => $summary->classroom_id,
                'learnerId' => $summary->user_id,
                'learnerName' => $this->userName($summary->user_id),
                'lastActivityAt' => $this->dates->iso($summary->last_activity_at),
                'lessonsCompletedCount' => $summary->lessons_completed_count,
                'assignmentsSubmittedCount' => $summary->assignments_submitted_count,
                'assignmentsOverdueCount' => $summary->assignments_overdue_count,
                'checkinsMissedCount' => $summary->checkins_missed_count,
                'feedbackUnreadCount' => $summary->feedback_unread_count,
                'participationScore' => $summary->participation_score,
                'riskLevel' => $summary->risk_level,
            ])->values()->all(),
            'alerts' => DB::table('lms_engagement_alerts')->whereIn('classroom_id', $classroomIds)->where('status', 'open')->latest('created_at')->get()->map(fn (object $alert): array => [
                'id' => $alert->id,
                'learnerName' => $this->userName($alert->user_id),
                'riskLevel' => $alert->risk_level,
                'reason' => $alert->reason,
            ])->values()->all(),
            'reminders' => DB::table('lms_reminders')->whereIn('classroom_id', $classroomIds)->latest('created_at')->limit(20)->get()->map(fn (object $reminder): array => [
                'id' => $reminder->id,
                'title' => $reminder->title,
                'status' => $reminder->status,
                'scheduledAt' => $this->dates->iso($reminder->scheduled_at),
            ])->values()->all(),
            'templates' => DB::table('lms_feedback_templates')->where('company_id', $actor->company_id)->where('status', 'active')->orderBy('title')->get()->map(fn (object $template): array => [
                'id' => $template->id,
                'title' => $template->title,
                'category' => $template->category,
                'bodyMd' => $template->body_md,
            ])->values()->all(),
            'classrooms' => Classroom::query()->whereIn('id', $classroomIds)->orderBy('name')->get(['id', 'name'])->map(fn (Classroom $classroom): array => [
                'id' => $classroom->id,
                'name' => $classroom->name,
            ])->values()->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createCheckin(User $actor, array $attributes): void
    {
        $classroom = $this->classroomForActor($actor, $attributes['classroom_id']);

        DB::table('lms_checkins')->insert([
            'id' => Uuid7::new(),
            'company_id' => $classroom->company_id,
            'classroom_id' => $classroom->id,
            'title' => $attributes['title'],
            'description' => $attributes['description'] ?? null,
            'checkin_type' => $attributes['checkin_type'],
            'questions_json' => json_encode($attributes['questions_json'] ?? []),
            'status' => $attributes['status'] ?? 'open',
            'opens_at' => $attributes['opens_at'] ?? now(),
            'closes_at' => $attributes['closes_at'] ?? null,
            'created_by' => $actor->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function respond(User $actor, string $checkinId, array $attributes): void
    {
        $checkin = DB::table('lms_checkins')->where('id', $checkinId)->first();
        abort_unless($checkin !== null, 404);

        $this->assertClassroomMember($actor, $checkin->classroom_id);

        if ($checkin->closes_at !== null && now()->greaterThan($checkin->closes_at)) {
            throw ValidationException::withMessages(['checkin' => 'This check-in is closed.']);
        }

        DB::table('lms_checkin_responses')->updateOrInsert(
            ['checkin_id' => $checkinId, 'user_id' => $actor->id],
            [
                'id' => Uuid7::new(),
                'company_id' => $checkin->company_id,
                'classroom_id' => $checkin->classroom_id,
                'answers_json' => json_encode($attributes['answers_json'] ?? []),
                'status' => 'submitted',
                'responded_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createReminder(User $actor, array $attributes): void
    {
        $classroom = $this->classroomForActor($actor, $attributes['classroom_id']);

        DB::table('lms_reminders')->insert([
            'id' => Uuid7::new(),
            'company_id' => $classroom->company_id,
            'classroom_id' => $classroom->id,
            'user_id' => $attributes['user_id'],
            'reminder_type' => $attributes['reminder_type'],
            'channel' => 'in_app',
            'title' => $attributes['title'],
            'message' => $attributes['message'] ?? null,
            'status' => 'pending',
            'scheduled_at' => $attributes['scheduled_at'] ?? now(),
            'created_by' => $actor->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createTemplate(User $actor, array $attributes): void
    {
        DB::table('lms_feedback_templates')->insert([
            'id' => Uuid7::new(),
            'company_id' => $actor->company_id,
            'title' => $attributes['title'],
            'body_md' => $attributes['body_md'],
            'category' => $attributes['category'] ?? null,
            'status' => 'active',
            'created_by' => $actor->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function resolveAlert(User $actor, string $alertId): void
    {
        $alert = DB::table('lms_engagement_alerts')->where('id', $alertId)->first();
        abort_unless($alert !== null, 404);
        $this->classroomForActor($actor, $alert->classroom_id);

        DB::table('lms_engagement_alerts')->where('id', $alertId)->update([
            'status' => 'resolved',
            'resolved_at' => now(),
            'resolved_by' => $actor->id,
            'updated_at' => now(),
        ]);

        $this->audit->record('lms', 'engagement.alert.resolved', [
            'actor_id' => $actor->id,
            'company_id' => $alert->company_id,
            'classroom_id' => $alert->classroom_id,
            'engagement_alert_id' => $alertId,
        ]);
    }

    /**
     * @return list<string>
     */
    private function classroomIds(User $actor): array
    {
        $classroomIds = ClassroomMember::query()
            ->where('user_id', $actor->id)
            ->where('status', ClassroomMemberStatus::Active)
            ->whereIn('position_code', [ClassroomPosition::Teacher, ClassroomPosition::AssistantTeacher, ClassroomPosition::Supervisor])
            ->pluck('classroom_id')
            ->map(fn (mixed $classroomId): string => (string) $classroomId)
            ->values()
            ->all();

        return array_values($classroomIds);
    }

    private function userName(mixed $userId): ?string
    {
        $user = is_string($userId) ? User::query()->whereKey($userId)->first() : null;

        return $user?->name;
    }

    private function classroomForActor(User $actor, string $classroomId): Classroom
    {
        abort_unless(in_array($classroomId, $this->classroomIds($actor), true), 403);

        return Classroom::query()->findOrFail($classroomId);
    }

    private function assertClassroomMember(User $actor, string $classroomId): void
    {
        abort_unless(
            ClassroomMember::query()
                ->where('classroom_id', $classroomId)
                ->where('user_id', $actor->id)
                ->where('status', ClassroomMemberStatus::Active)
                ->exists(),
            403,
        );
    }

    /**
     * @param  list<string>  $classroomIds
     */
    private function refreshSummaries(array $classroomIds): void
    {
        foreach ($classroomIds as $classroomId) {
            $learnerIds = ClassroomMember::query()
                ->where('classroom_id', $classroomId)
                ->where('position_code', ClassroomPosition::Student)
                ->where('status', ClassroomMemberStatus::Active)
                ->pluck('user_id');

            foreach ($learnerIds as $learnerId) {
                $progress = Progress::query()->where('classroom_id', $classroomId)->where('user_id', $learnerId)->get();
                $lessons = (int) $progress->sum('completed_lessons');
                $submitted = Submission::query()->where('classroom_id', $classroomId)->where('learner_id', $learnerId)->whereIn('status', ['submitted', 'late', 'resubmitted'])->count();
                $unreadFeedback = AssignmentGrade::query()->where('classroom_id', $classroomId)->where('learner_id', $learnerId)->whereIn('status', [AssignmentGradeStatus::Returned, AssignmentGradeStatus::NeedsRevision])->whereNull('feedback_read_at')->count();
                $score = min(100, ($lessons * 20) + ($submitted * 20) - ($unreadFeedback * 10));
                $riskLevel = $score < 40 ? 'high' : ($score < 70 ? 'watch' : 'normal');

                DB::table('lms_learner_engagement_summaries')->updateOrInsert(
                    ['classroom_id' => $classroomId, 'user_id' => $learnerId],
                    [
                        'id' => Uuid7::new(),
                        'company_id' => Classroom::query()->whereKey($classroomId)->value('company_id'),
                        'last_activity_at' => $progress->max('last_activity_at'),
                        'lessons_completed_count' => $lessons,
                        'assignments_submitted_count' => $submitted,
                        'assignments_overdue_count' => 0,
                        'checkins_missed_count' => 0,
                        'feedback_unread_count' => $unreadFeedback,
                        'participation_score' => $score,
                        'risk_level' => $riskLevel,
                        'metrics_json' => json_encode(['computed' => true]),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                );
            }
        }
    }
}
