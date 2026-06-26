<?php

use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Core\Enums\Permission;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\Core\Support\Uuid\Uuid7;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Enums\ProgressStatus;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomMember;
use Modules\LMS\Models\Progress;
use Spatie\Permission\Models\Permission as SpatiePermission;

todo('lesson completion emits engagement event');
todo('overdue assignment emits engagement event');
todo('teacher can create classroom checkin with structured questions');
todo('learner can submit one response per checkin');
todo('checkin response is blocked after close time');
todo('reminder can be scheduled for at risk learner');
todo('feedback template can be reused when returning assignment feedback');
todo('learner engagement summary aggregates lessons submissions checkins and feedback');
todo('recommendation is created from low engagement signals');
todo('engagement rule opens alert when inactivity and overdue thresholds are met');
todo('teacher can resolve engagement alert with audit metadata');

test('teacher can manage promoted engagement checkins reminders templates and alerts', function () {
    [$company, $teacher, $learner, $classroom] = createEngagementFixture();

    $this->actingAs($teacher)
        ->post(route('lms.engagement.checkins.store'), [
            'classroom_id' => $classroom->id,
            'title' => 'Weekly pulse',
            'checkin_type' => 'pulse',
            'questions_json' => [['key' => 'mood', 'label' => 'How are you?']],
            'status' => 'open',
        ])
        ->assertRedirect(route('lms.engagement.index'));

    $checkinId = DB::table('lms_checkins')->where('title', 'Weekly pulse')->value('id');

    $this->actingAs($learner)
        ->post(route('lms.engagement.checkins.respond', $checkinId), [
            'answers_json' => ['mood' => 'focused'],
        ])
        ->assertRedirect(route('lms.engagement.index'));

    $this->actingAs($teacher)
        ->post(route('lms.engagement.reminders.store'), [
            'classroom_id' => $classroom->id,
            'user_id' => $learner->id,
            'reminder_type' => 'follow_up',
            'title' => 'Practice kana',
        ])
        ->assertRedirect(route('lms.engagement.index'));

    $this->actingAs($teacher)
        ->post(route('lms.engagement.templates.store'), [
            'title' => 'Encourage revision',
            'body_md' => 'Please review your particles.',
            'category' => 'feedback',
        ])
        ->assertRedirect(route('lms.engagement.index'));

    $alertId = Uuid7::new();
    DB::table('lms_engagement_alerts')->insert([
        'id' => $alertId,
        'company_id' => $company->id,
        'classroom_id' => $classroom->id,
        'user_id' => $learner->id,
        'alert_type' => 'low_participation',
        'risk_level' => 'watch',
        'status' => 'open',
        'reason' => 'No recent practice.',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($teacher)
        ->get(route('lms.engagement.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/engagement/index', false)
            ->where('checkins.0.title', 'Weekly pulse')
            ->where('checkins.0.responsesCount', 1)
            ->where('reminders.0.title', 'Practice kana')
            ->where('templates.0.title', 'Encourage revision')
            ->where('alerts.0.id', $alertId)
            ->where('summaries.0.learnerId', $learner->id)
        );

    $this->actingAs($teacher)
        ->post(route('lms.engagement.alerts.resolve', $alertId))
        ->assertRedirect(route('lms.engagement.index'));

    $this->assertDatabaseHas('lms_engagement_alerts', [
        'id' => $alertId,
        'status' => 'resolved',
        'resolved_by' => $teacher->id,
    ]);
});

/**
 * @return array{0: Company, 1: User, 2: User, 3: Classroom}
 */
function createEngagementFixture(): array
{
    $company = Company::factory()->create();
    $teacher = User::factory()->for($company)->create();
    SpatiePermission::findOrCreate(Permission::LmsReportTeacherView->value);
    $teacher->givePermissionTo(Permission::LmsReportTeacherView->value);
    $learner = User::factory()->for($company)->create();
    $classroom = Classroom::factory()->create(['company_id' => $company->id]);
    ClassroomMember::factory()->forClassroom($classroom)->create([
        'user_id' => $teacher->id,
        'position_code' => ClassroomPosition::Teacher,
        'status' => ClassroomMemberStatus::Active,
    ]);
    ClassroomMember::factory()->forClassroom($classroom)->create([
        'user_id' => $learner->id,
        'position_code' => ClassroomPosition::Student,
        'status' => ClassroomMemberStatus::Active,
    ]);
    Progress::factory()->create([
        'company_id' => $company->id,
        'classroom_id' => $classroom->id,
        'user_id' => $learner->id,
        'completed_lessons' => 1,
        'total_lessons' => 4,
        'progress_percent' => 25,
        'status' => ProgressStatus::InProgress,
        'last_activity_at' => now(),
    ]);

    return [$company, $teacher, $learner, $classroom];
}
