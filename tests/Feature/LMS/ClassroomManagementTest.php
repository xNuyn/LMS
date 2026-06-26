<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Core\Enums\Permission;
use Modules\Core\Enums\Role;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\Core\Support\CompanyContext;
use Modules\LMS\Enums\AssignmentStatus;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Enums\ClassroomStatus;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Enums\CourseRevisionStatus;
use Modules\LMS\Mail\ClassroomInvitationMail;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\ClassroomCourse;
use Modules\LMS\Models\ClassroomInvitation;
use Modules\LMS\Models\ClassroomMember;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\CourseRevision;
use Modules\LMS\Models\Submission;
use Modules\LMS\Services\Classroom\ClassroomAssignmentService;
use Modules\LMS\Services\Classroom\ClassroomInvitationService;
use Spatie\Permission\Models\Permission as SpatiePermission;
use Spatie\Permission\Models\Role as SpatieRole;

if (! function_exists('grantLmsClassroomPermissions')) {
    function grantLmsClassroomPermissions(User $user, Permission ...$permissions): User
    {
        foreach ($permissions as $permission) {
            SpatiePermission::findOrCreate($permission->value);
        }

        $user->givePermissionTo(array_map(
            static fn (Permission $permission): string => $permission->value,
            $permissions,
        ));

        return $user;
    }
}

test('classroom policies enforce company scoped access', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();
    $manager = grantLmsClassroomPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsClassroomView,
        Permission::LmsClassroomUpdate,
        Permission::LmsClassroomArchive,
    );
    $outsider = grantLmsClassroomPermissions(
        User::factory()->for($otherCompany)->create(),
        Permission::LmsClassroomView,
        Permission::LmsClassroomUpdate,
    );
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'status' => ClassroomStatus::Draft,
    ]);

    expect($manager->can('view', $classroom))->toBeTrue()
        ->and($manager->can('update', $classroom))->toBeTrue()
        ->and($manager->can('archive', $classroom))->toBeTrue()
        ->and($outsider->can('view', $classroom))->toBeFalse()
        ->and($outsider->can('update', $classroom))->toBeFalse();
});

test('classroom member policies allow active member access and classroom manager access', function () {
    $company = Company::factory()->create();
    $manager = grantLmsClassroomPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsMemberManage,
    );
    $student = User::factory()->for($company)->create();
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'status' => ClassroomStatus::Active,
    ]);
    $member = ClassroomMember::factory()->forClassroom($classroom)->create([
        'user_id' => $student->id,
        'position_code' => ClassroomPosition::Student,
        'status' => ClassroomMemberStatus::Active,
    ]);

    expect($student->can('view', $classroom))->toBeTrue()
        ->and($student->can('view', $member))->toBeTrue()
        ->and($student->can('manage', $member))->toBeFalse()
        ->and($manager->can('manage', $member))->toBeTrue();
});

test('classroom list backend is scoped to the manager company', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();
    $manager = grantLmsClassroomPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsClassroomView,
        Permission::LmsClassroomCreate,
    );
    $visibleClassroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'name' => 'N5 Morning Cohort',
        'code' => 'JP-N5-AM',
    ]);
    Classroom::factory()->create([
        'company_id' => $otherCompany->id,
        'name' => 'Other Company Classroom',
    ]);

    $this->actingAs($manager)
        ->get(route('lms.classrooms.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/classrooms/index', false)
            ->where('classrooms.data.0.id', $visibleClassroom->id)
            ->where('classrooms.data.0.name', 'N5 Morning Cohort')
            ->where('classrooms.meta.total', 1)
            ->where('can.createClassroom', true)
        );
});

test('classroom manager can create update and view classroom pages', function () {
    $company = Company::factory()->create();
    $manager = grantLmsClassroomPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsClassroomView,
        Permission::LmsClassroomCreate,
        Permission::LmsClassroomUpdate,
    );

    $this->actingAs($manager)
        ->get(route('lms.classrooms.create'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/classrooms/create', false)
            ->where('defaults.name', '')
            ->has('options.statuses')
        );

    $this->actingAs($manager)
        ->post(route('lms.classrooms.store'), [
            'name' => 'N5 Evening Class',
            'code' => 'JP-N5-PM',
            'description' => 'Japanese foundation class for evening learners.',
            'starts_at' => '2026-06-01',
            'ends_at' => '2026-08-31',
        ])
        ->assertRedirect();

    $classroom = Classroom::query()
        ->where('company_id', $company->id)
        ->where('code', 'JP-N5-PM')
        ->firstOrFail();

    $this->assertDatabaseHas('lms_classrooms', [
        'id' => $classroom->id,
        'company_id' => $company->id,
        'name' => 'N5 Evening Class',
        'status' => 'draft',
        'created_by' => $manager->id,
    ]);
    expect($classroom->starts_at?->toDateString())->toBe('2026-06-01')
        ->and($classroom->ends_at?->toDateString())->toBe('2026-08-31');

    $this->actingAs($manager)
        ->get(route('lms.classrooms.show', $classroom))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/classrooms/show', false)
            ->where('classroom.id', $classroom->id)
            ->where('classroom.code', 'JP-N5-PM')
            ->where('can.updateClassroom', true)
        );

    $this->actingAs($manager)
        ->patch(route('lms.classrooms.update', $classroom), [
            'name' => 'N5 Evening Conversation',
            'code' => 'JP-N5-PM',
            'description' => 'Updated operating notes.',
            'starts_at' => '2026-06-01',
            'ends_at' => '2026-09-15',
        ])
        ->assertRedirect(route('lms.classrooms.show', $classroom));

    $this->assertDatabaseHas('lms_classrooms', [
        'id' => $classroom->id,
        'name' => 'N5 Evening Conversation',
        'updated_by' => $manager->id,
    ]);
    expect($classroom->fresh()->ends_at?->toDateString())->toBe('2026-09-15');
});

test('classroom create generates and normalizes class codes', function () {
    $company = Company::factory()->create();
    $manager = grantLmsClassroomPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsClassroomCreate,
    );

    $this->actingAs($manager)
        ->post(route('lms.classrooms.store'), [
            'name' => 'Lớp tiếng Nhật N5',
            'code' => '',
            'description' => null,
            'starts_at' => null,
            'ends_at' => null,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('lms_classrooms', [
        'company_id' => $company->id,
        'name' => 'Lớp tiếng Nhật N5',
        'code' => 'LOP-TIENG-NHAT-N5',
        'status' => 'draft',
    ]);

    $this->actingAs($manager)
        ->post(route('lms.classrooms.store'), [
            'name' => 'N4 Evening',
            'code' => ' jp n4 pm ',
            'description' => null,
            'starts_at' => null,
            'ends_at' => null,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('lms_classrooms', [
        'company_id' => $company->id,
        'name' => 'N4 Evening',
        'code' => 'JP-N4-PM',
    ]);
});

test('classroom create rejects duplicate codes and invalid date order', function () {
    $company = Company::factory()->create();
    $manager = grantLmsClassroomPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsClassroomCreate,
    );
    Classroom::factory()->create([
        'company_id' => $company->id,
        'code' => 'JP-N5-PM',
    ]);

    $this->actingAs($manager)
        ->post(route('lms.classrooms.store'), [
            'name' => 'Duplicate Code',
            'code' => ' jp n5 pm ',
            'description' => null,
            'starts_at' => null,
            'ends_at' => null,
        ])
        ->assertSessionHasErrors('code');

    $this->actingAs($manager)
        ->post(route('lms.classrooms.store'), [
            'name' => 'Invalid Dates',
            'code' => 'JP-N5-DATES',
            'description' => null,
            'starts_at' => '2026-09-01',
            'ends_at' => '2026-08-31',
        ])
        ->assertSessionHasErrors('ends_at');
});

test('classroom detail exposes friendly classroom operation labels and curriculum titles', function () {
    $company = Company::factory()->create();
    $manager = grantLmsClassroomPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsClassroomView,
        Permission::LmsClassroomUpdate,
    );
    $student = User::factory()->for($company)->create();
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'status' => ClassroomStatus::Active,
    ]);
    $course = Course::factory()->forCompany($company)->published()->create([
        'title' => 'Japanese N5 Foundation',
    ]);
    $revision = CourseRevision::factory()->forCourse($course)->create([
        'title' => 'Japanese N5 Foundation v1',
    ]);

    ClassroomMember::factory()->forClassroom($classroom)->create([
        'user_id' => $student->id,
        'position_code' => ClassroomPosition::AssistantTeacher,
        'status' => ClassroomMemberStatus::Active,
    ]);
    ClassroomCourse::factory()->forClassroom($classroom)->create([
        'course_id' => $course->id,
        'course_revision_id' => $revision->id,
        'course_snapshot_json' => ['course_title' => 'Japanese N5 Snapshot Title'],
    ]);
    ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Week 1 Quiz',
        'status' => AssignmentStatus::Published,
    ]);

    $this->actingAs($manager)
        ->get(route('lms.classrooms.show', $classroom))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/classrooms/show', false)
            ->where('classroom.status', 'active')
            ->where('classroom.members.0.name', $student->name)
            ->where('classroom.members.0.email', $student->email)
            ->where('classroom.members.0.position', 'assistant_teacher')
            ->where('classroom.members.0.status', 'active')
            ->where('classroom.curriculum.0.title', 'Japanese N5 Snapshot Title')
            ->where('classroom.curriculum.0.status', 'active')
            ->where('classroom.assignments.0.title', 'Week 1 Quiz')
            ->where('classroom.assignments.0.status', 'published')
        );
});

test('classroom lifecycle transitions from draft to active closed archived and restored draft', function () {
    $company = Company::factory()->create();
    $manager = grantLmsClassroomPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsClassroomView,
        Permission::LmsClassroomUpdate,
        Permission::LmsClassroomArchive,
    );
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'status' => ClassroomStatus::Draft,
    ]);

    $this->actingAs($manager)
        ->post(route('lms.classrooms.activate', $classroom))
        ->assertRedirect(route('lms.classrooms.show', $classroom));

    expect($classroom->fresh()->status)->toBe(ClassroomStatus::Active);

    $this->actingAs($manager)
        ->post(route('lms.classrooms.close', $classroom))
        ->assertRedirect(route('lms.classrooms.show', $classroom));

    expect($classroom->fresh()->status)->toBe(ClassroomStatus::Closed);

    $this->actingAs($manager)
        ->post(route('lms.classrooms.archive', $classroom))
        ->assertRedirect(route('lms.classrooms.show', $classroom));

    expect($classroom->fresh()->status)->toBe(ClassroomStatus::Archived)
        ->and($manager->can('restore', $classroom->fresh()))->toBeTrue();

    $this->actingAs($manager)
        ->post(route('lms.classrooms.restore', $classroom))
        ->assertRedirect(route('lms.classrooms.show', $classroom));

    expect($classroom->fresh()->status)->toBe(ClassroomStatus::Draft);
});

test('classroom member manager can add existing users and duplicate active members are rejected', function () {
    $company = Company::factory()->create();
    $manager = grantLmsClassroomPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsMemberManage,
    );
    $student = User::factory()->create();
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'status' => ClassroomStatus::Active,
    ]);

    $this->actingAs($manager)
        ->post(route('lms.classrooms.members.store', $classroom), [
            'user_id' => $student->id,
            'position_code' => ClassroomPosition::Student->value,
        ])
        ->assertRedirect(route('lms.classrooms.members.index', $classroom));

    $this->assertDatabaseHas('lms_classroom_members', [
        'company_id' => $company->id,
        'classroom_id' => $classroom->id,
        'user_id' => $student->id,
        'position_code' => ClassroomPosition::Student->value,
        'status' => ClassroomMemberStatus::Active->value,
        'source' => 'manual',
        'invited_by' => $manager->id,
    ]);

    $this->actingAs($manager)
        ->post(route('lms.classrooms.members.store', $classroom), [
            'user_id' => $student->id,
            'position_code' => ClassroomPosition::Student->value,
        ])
        ->assertSessionHasErrors('user_id');
});

test('classroom member manager can add staff role users and their own account as students', function () {
    $company = Company::factory()->create();
    SpatieRole::findOrCreate(Role::Manager->value);
    SpatieRole::findOrCreate(Role::Staff->value);
    $manager = grantLmsClassroomPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsMemberManage,
    );
    $manager->assignRole(Role::Manager->value);
    $staff = User::factory()->for($company)->create();
    $staff->assignRole(Role::Staff->value);
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'status' => ClassroomStatus::Active,
    ]);

    $this->actingAs($manager)
        ->post(route('lms.classrooms.members.store', $classroom), [
            'user_id' => $manager->id,
            'position_code' => ClassroomPosition::Student->value,
        ])
        ->assertRedirect(route('lms.classrooms.members.index', $classroom));

    $this->actingAs($manager)
        ->post(route('lms.classrooms.members.store', $classroom), [
            'user_id' => $staff->id,
            'position_code' => ClassroomPosition::Student->value,
        ])
        ->assertRedirect(route('lms.classrooms.members.index', $classroom));

    $this->assertDatabaseHas('lms_classroom_members', [
        'company_id' => $company->id,
        'classroom_id' => $classroom->id,
        'user_id' => $manager->id,
        'position_code' => ClassroomPosition::Student->value,
        'status' => ClassroomMemberStatus::Active->value,
    ]);

    $this->assertDatabaseHas('lms_classroom_members', [
        'company_id' => $company->id,
        'classroom_id' => $classroom->id,
        'user_id' => $staff->id,
        'position_code' => ClassroomPosition::Student->value,
        'status' => ClassroomMemberStatus::Active->value,
    ]);
});

test('classroom member manager can change position suspend reactivate and remove members', function () {
    $company = Company::factory()->create();
    $manager = grantLmsClassroomPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsMemberManage,
    );
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'status' => ClassroomStatus::Active,
    ]);
    $member = ClassroomMember::factory()->forClassroom($classroom)->create([
        'position_code' => ClassroomPosition::Student,
        'status' => ClassroomMemberStatus::Active,
    ]);

    $this->actingAs($manager)
        ->patch(route('lms.classrooms.members.update', [$classroom, $member]), [
            'position_code' => ClassroomPosition::ClassMonitor->value,
        ])
        ->assertRedirect(route('lms.classrooms.members.index', $classroom));

    expect($member->fresh()->position_code)->toBe(ClassroomPosition::ClassMonitor);

    $this->actingAs($manager)
        ->post(route('lms.classrooms.members.suspend', [$classroom, $member]))
        ->assertRedirect(route('lms.classrooms.members.index', $classroom));

    expect($member->fresh()->status)->toBe(ClassroomMemberStatus::Suspended);

    $this->actingAs($manager)
        ->post(route('lms.classrooms.members.reactivate', [$classroom, $member]))
        ->assertRedirect(route('lms.classrooms.members.index', $classroom));

    expect($member->fresh()->status)->toBe(ClassroomMemberStatus::Active);

    $this->actingAs($manager)
        ->post(route('lms.classrooms.members.remove', [$classroom, $member]))
        ->assertRedirect(route('lms.classrooms.members.index', $classroom));

    $member->refresh();

    expect($member->status)->toBe(ClassroomMemberStatus::Removed)
        ->and($member->left_at)->not->toBeNull();
});

test('classroom member mutations reject cross company access', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();
    $manager = grantLmsClassroomPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsMemberManage,
    );
    $otherClassroom = Classroom::factory()->create(['company_id' => $otherCompany->id]);
    $member = ClassroomMember::factory()->forClassroom($otherClassroom)->create();

    $this->actingAs($manager)
        ->patch(route('lms.classrooms.members.update', [$otherClassroom, $member]), [
            'position_code' => ClassroomPosition::Teacher->value,
        ])
        ->assertForbidden();
});

test('classroom member manager can create and revoke invitation tokens without storing raw token', function () {
    Mail::fake();

    $company = Company::factory()->create();
    $manager = grantLmsClassroomPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsMemberManage,
    );
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'status' => ClassroomStatus::Active,
    ]);

    $response = $this->actingAs($manager)
        ->post(route('lms.classrooms.invitations.store', $classroom), [
            'email' => 'learner@gmail.com',
            'position_code' => ClassroomPosition::Student->value,
            'expires_at' => now()->addDays(3)->toDateTimeString(),
        ])
        ->assertRedirect(route('lms.classrooms.members.index', $classroom));

    $token = $response->getSession()->get('invitation_token');
    expect($token)->toBeString()->not->toBeEmpty();

    $invitation = ClassroomInvitation::query()
        ->where('classroom_id', $classroom->id)
        ->where('email', 'learner@gmail.com')
        ->firstOrFail();

    expect($invitation->token_hash)->not->toBe($token)
        ->and($invitation->token_hash)->toBe(hash('sha256', $token));

    Mail::assertQueued(
        ClassroomInvitationMail::class,
        fn (ClassroomInvitationMail $mail): bool => $mail->hasTo('learner@gmail.com')
            && $mail->classroomName === $classroom->name
            && $mail->invitationUrl === route('lms.invitations.show', $token),
    );

    $this->actingAs($manager)
        ->post(route('lms.classrooms.invitations.revoke', [$classroom, $invitation]))
        ->assertRedirect(route('lms.classrooms.members.index', $classroom));

    expect($invitation->fresh()->status->value)->toBe('revoked');
});

test('classroom invitation defaults to five days and queues email when expiry is omitted', function () {
    Mail::fake();
    Carbon::setTestNow($now = Carbon::parse('2026-05-25 09:00:00'));

    try {
        $company = Company::factory()->create();
        $manager = grantLmsClassroomPermissions(
            User::factory()->for($company)->create(),
            Permission::LmsMemberManage,
        );
        $classroom = Classroom::factory()->create([
            'company_id' => $company->id,
            'status' => ClassroomStatus::Active,
        ]);

        $response = $this->actingAs($manager)
            ->post(route('lms.classrooms.invitations.store', $classroom), [
                'email' => 'default.expiry@gmail.com',
                'position_code' => ClassroomPosition::Student->value,
            ])
            ->assertRedirect(route('lms.classrooms.members.index', $classroom));

        $token = $response->getSession()->get('invitation_token');
        $invitation = ClassroomInvitation::query()
            ->where('classroom_id', $classroom->id)
            ->where('email', 'default.expiry@gmail.com')
            ->firstOrFail();

        expect($invitation->expires_at?->equalTo($now->copy()->addDays(5)))->toBeTrue();

        Mail::assertQueued(
            ClassroomInvitationMail::class,
            fn (ClassroomInvitationMail $mail): bool => $mail->hasTo('default.expiry@gmail.com')
                && $mail->classroomCode === $classroom->code
                && $mail->position === __('lms::classrooms/show.positions.student')
                && $mail->invitationUrl === route('lms.invitations.show', $token),
        );
    } finally {
        Carbon::setTestNow();
    }
});

test('classroom invitation default expiration days can be configured', function () {
    Mail::fake();
    config(['lms.invitations.default_expiration_days' => 9]);
    Carbon::setTestNow($now = Carbon::parse('2026-05-25 09:00:00'));

    try {
        $company = Company::factory()->create();
        $manager = grantLmsClassroomPermissions(
            User::factory()->for($company)->create(),
            Permission::LmsMemberManage,
        );
        $classroom = Classroom::factory()->create([
            'company_id' => $company->id,
            'status' => ClassroomStatus::Active,
        ]);

        $this->actingAs($manager)
            ->post(route('lms.classrooms.invitations.store', $classroom), [
                'email' => 'configured.expiry@gmail.com',
                'position_code' => ClassroomPosition::Student->value,
            ])
            ->assertRedirect(route('lms.classrooms.members.index', $classroom));

        $invitation = ClassroomInvitation::query()
            ->where('classroom_id', $classroom->id)
            ->where('email', 'configured.expiry@gmail.com')
            ->firstOrFail();

        expect($invitation->expires_at?->equalTo($now->copy()->addDays(9)))->toBeTrue();
    } finally {
        Carbon::setTestNow();
    }
});

test('bulk classroom invitations queue one email per recipient', function () {
    Mail::fake();

    $company = Company::factory()->create();
    $manager = grantLmsClassroomPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsMemberManage,
    );
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'status' => ClassroomStatus::Active,
    ]);

    $this->actingAs($manager)
        ->post(route('lms.classrooms.invitations.bulk', $classroom), [
            'emails' => ['first.learner@gmail.com', 'second.learner@gmail.com'],
            'position_code' => ClassroomPosition::Student->value,
        ])
        ->assertRedirect(route('lms.classrooms.members.index', $classroom));

    Mail::assertQueued(ClassroomInvitationMail::class, 2);
    Mail::assertQueued(
        ClassroomInvitationMail::class,
        fn (ClassroomInvitationMail $mail): bool => $mail->hasTo('first.learner@gmail.com'),
    );
    Mail::assertQueued(
        ClassroomInvitationMail::class,
        fn (ClassroomInvitationMail $mail): bool => $mail->hasTo('second.learner@gmail.com'),
    );
});

test('draft classroom blocks learner invitations', function () {
    Mail::fake();

    $company = Company::factory()->create();
    $manager = grantLmsClassroomPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsMemberManage,
    );
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'status' => ClassroomStatus::Draft,
    ]);

    $this->actingAs($manager)
        ->post(route('lms.classrooms.invitations.store', $classroom), [
            'email' => 'draft.learner@gmail.com',
            'position_code' => ClassroomPosition::Student->value,
        ])
        ->assertForbidden();

    $this->assertDatabaseMissing('lms_classroom_invitations', [
        'classroom_id' => $classroom->id,
        'email' => 'draft.learner@gmail.com',
    ]);
    Mail::assertNothingQueued();
});

test('pending invitation cannot be accepted while classroom is draft', function () {
    $company = Company::factory()->create();
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'status' => ClassroomStatus::Draft,
    ]);
    $learner = User::factory()->create(['email' => 'blocked.learner@gmail.com']);
    $token = 'draft-accept-token';
    $invitation = ClassroomInvitation::factory()->forClassroom($classroom)->create([
        'email' => 'blocked.learner@gmail.com',
        'token_hash' => hash('sha256', $token),
        'position_code' => ClassroomPosition::Student,
        'expires_at' => now()->addDay(),
    ]);

    $this->get(route('lms.invitations.show', $token))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/invitations/show', false)
            ->where('state', 'pending')
            ->where('canAccept', false)
            ->where('invitation.classroomStatus', 'draft')
        );

    $this->actingAs($learner)
        ->post(route('lms.invitations.accept', $token))
        ->assertRedirect(route('lms.invitations.show', $token))
        ->assertSessionHasErrors('classroom');

    $this->assertDatabaseMissing('lms_classroom_members', [
        'classroom_id' => $classroom->id,
        'user_id' => $learner->id,
        'source' => 'invitation',
    ]);
    expect($invitation->fresh()->status->value)->toBe('pending');
});

test('invitation landing handles pending expired and invalid token states', function () {
    $company = Company::factory()->create();
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'name' => 'N4 Conversation',
        'code' => 'JP-N4-CNV',
        'status' => ClassroomStatus::Active,
    ]);
    $service = app(ClassroomInvitationService::class);
    $token = 'pending-token';
    $expiredToken = 'expired-token';

    ClassroomInvitation::factory()->forClassroom($classroom)->create([
        'email' => 'pending@gmail.com',
        'token_hash' => hash('sha256', $token),
        'expires_at' => now()->addDays(2),
    ]);
    $expiredInvitation = ClassroomInvitation::factory()->forClassroom($classroom)->create([
        'email' => 'expired@gmail.com',
        'token_hash' => hash('sha256', $expiredToken),
        'expires_at' => now()->subMinute(),
    ]);

    $this->get(route('lms.invitations.show', $token))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/invitations/show', false)
            ->where('state', 'pending')
            ->where('invitation.classroomName', 'N4 Conversation')
            ->where('isAuthenticated', false)
            ->where('canAccept', true)
            ->where('loginUrl', route('lms.invitations.login', $token))
            ->where('registerUrl', route('lms.invitations.register', $token))
        );

    $this->get(route('lms.invitations.show', $expiredToken))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/invitations/show', false)
            ->where('state', 'expired')
        );

    expect($expiredInvitation->fresh()->status->value)->toBe('expired')
        ->and($service->invitationForToken('missing-token'))->toBeNull();

    $this->get(route('lms.invitations.show', 'missing-token'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/invitations/show', false)
            ->where('state', 'invalid')
        );
});

test('invited learner can accept token and becomes active classroom member', function () {
    $company = Company::factory()->create();
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'status' => ClassroomStatus::Active,
    ]);
    $learner = User::factory()->create(['email' => 'learner@gmail.com']);
    $token = 'accept-token';
    $invitation = ClassroomInvitation::factory()->forClassroom($classroom)->create([
        'email' => 'learner@gmail.com',
        'token_hash' => hash('sha256', $token),
        'position_code' => ClassroomPosition::Student,
        'expires_at' => now()->addDay(),
    ]);

    $this->post(route('lms.invitations.accept', $token))
        ->assertRedirect(route('lms.invitations.login', $token));

    $this->actingAs($learner)
        ->post(route('lms.invitations.accept', $token))
        ->assertRedirect(route('lms.student.home'));

    $this->assertDatabaseHas('lms_classroom_members', [
        'company_id' => $company->id,
        'classroom_id' => $classroom->id,
        'user_id' => $learner->id,
        'position_code' => ClassroomPosition::Student->value,
        'status' => ClassroomMemberStatus::Active->value,
        'source' => 'invitation',
    ]);

    expect($invitation->fresh()->status->value)->toBe('accepted')
        ->and($invitation->fresh()->accepted_by)->toBe($learner->id);
});

test('invitation auth launch routes preserve claim intent with invited email', function () {
    $company = Company::factory()->create();
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'status' => ClassroomStatus::Active,
    ]);
    $token = 'launch-token';
    ClassroomInvitation::factory()->forClassroom($classroom)->create([
        'email' => 'launch.learner@gmail.com',
        'token_hash' => hash('sha256', $token),
        'position_code' => ClassroomPosition::Student,
        'expires_at' => now()->addDay(),
    ]);

    $this->get(route('lms.invitations.register', $token))
        ->assertRedirect(route('register', [
            'email' => 'launch.learner@gmail.com',
            'invitation' => $token,
        ]))
        ->assertSessionHas('url.intended', route('lms.invitations.claim', $token));

    $this->get(route('lms.invitations.login', $token))
        ->assertRedirect(route('login', [
            'email' => 'launch.learner@gmail.com',
            'invitation' => $token,
        ]))
        ->assertSessionHas('url.intended', route('lms.invitations.claim', $token));
});

test('authenticated user can switch account from invitation email mismatch', function () {
    $company = Company::factory()->create();
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'status' => ClassroomStatus::Active,
    ]);
    $token = 'switch-account-token';
    $currentUser = User::factory()->create(['email' => 'wrong.account@gmail.com']);
    ClassroomInvitation::factory()->forClassroom($classroom)->create([
        'email' => 'invited.learner@gmail.com',
        'token_hash' => hash('sha256', $token),
        'position_code' => ClassroomPosition::Student,
        'expires_at' => now()->addDay(),
    ]);

    $this->actingAs($currentUser)
        ->post(route('lms.invitations.switch-account', $token))
        ->assertRedirect(route('login', [
            'email' => 'invited.learner@gmail.com',
            'invitation' => $token,
        ]))
        ->assertSessionHas('url.intended', route('lms.invitations.claim', $token));

    $this->assertGuest();
});

test('new learner registration from invitation redirects to claim and joins class', function () {
    $company = Company::factory()->create();
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'status' => ClassroomStatus::Active,
    ]);
    $token = 'register-claim-token';
    $invitation = ClassroomInvitation::factory()->forClassroom($classroom)->create([
        'email' => 'new.learner@gmail.com',
        'token_hash' => hash('sha256', $token),
        'position_code' => ClassroomPosition::Student,
        'expires_at' => now()->addDay(),
    ]);

    $this->get(route('lms.invitations.register', $token));

    $this->post(route('register.store'), [
        'name' => 'New Learner',
        'email' => 'new.learner@gmail.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect(route('lms.invitations.claim', $token));

    $user = User::query()->where('email', 'new.learner@gmail.com')->firstOrFail();

    $this->get(route('lms.invitations.claim', $token))
        ->assertRedirect(route('lms.student.home'));

    $this->assertDatabaseHas('lms_classroom_members', [
        'company_id' => $company->id,
        'classroom_id' => $classroom->id,
        'user_id' => $user->id,
        'position_code' => ClassroomPosition::Student->value,
        'status' => ClassroomMemberStatus::Active->value,
        'source' => 'invitation',
    ]);

    expect($invitation->fresh()->status->value)->toBe('accepted')
        ->and($invitation->fresh()->accepted_by)->toBe($user->id);
});

test('classroom member page returns members invitations and selectable users', function () {
    config(['lms.invitations.default_expiration_days' => 6]);

    $company = Company::factory()->create();
    $manager = grantLmsClassroomPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsMemberManage,
    );
    $learner = User::factory()->for($company)->create([
        'name' => 'Sakura Learner',
        'email' => 'sakura@gmail.com',
    ]);
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'name' => 'N5 Starter',
    ]);
    $member = ClassroomMember::factory()->forClassroom($classroom)->create([
        'user_id' => $learner->id,
        'position_code' => ClassroomPosition::Student,
        'status' => ClassroomMemberStatus::Active,
    ]);
    $invitation = ClassroomInvitation::factory()->forClassroom($classroom)->create([
        'email' => 'invitee@gmail.com',
    ]);

    $this->actingAs($manager)
        ->get(route('lms.classrooms.members.index', $classroom))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/classrooms/members', false)
            ->where('classroom.id', $classroom->id)
            ->where('members.0.id', $member->id)
            ->where('members.0.email', 'sakura@gmail.com')
            ->where('invitations.0.id', $invitation->id)
            ->has('options.users')
            ->has('options.positions')
            ->where('options.invitationDefaultExpirationDays', 6)
        );
});

test('classroom member page always exposes the current user as a selectable member', function () {
    $company = Company::factory()->create();
    $manager = grantLmsClassroomPermissions(
        User::factory()->for($company)->create([
            'name' => 'ZZZ Manager',
            'email' => 'manager@example.com',
        ]),
        Permission::LmsMemberManage,
    );
    User::factory()
        ->count(105)
        ->for($company)
        ->sequence(fn ($sequence): array => [
            'name' => sprintf('AAA User %03d', $sequence->index),
        ])
        ->create();
    $classroom = Classroom::factory()->create(['company_id' => $company->id]);

    $this->actingAs($manager)
        ->get(route('lms.classrooms.members.index', $classroom))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/classrooms/members', false)
            ->where('options.users.0.id', $manager->id)
            ->where('options.users.0.email', 'manager@example.com')
        );
});

test('classroom curriculum page attaches only published revisions and exposes availability controls', function () {
    $company = Company::factory()->create();
    $manager = grantLmsClassroomPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsClassroomUpdate,
    );
    $classroom = Classroom::factory()->create(['company_id' => $company->id]);
    $publishedCourse = Course::factory()->forCompany($company)->published()->create([
        'title' => 'Japanese N5 Grammar',
    ]);
    $publishedRevision = CourseRevision::factory()->forCourse($publishedCourse)->create([
        'title' => 'Initial N5 Grammar',
    ]);
    $draftCourse = Course::factory()->forCompany($company)->create([
        'status' => ContentStatus::Draft,
    ]);
    $draftRevision = CourseRevision::factory()->forCourse($draftCourse)->create();

    $this->actingAs($manager)
        ->get(route('lms.classrooms.curriculum.index', $classroom))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/classrooms/curriculum', false)
            ->where('classroom.id', $classroom->id)
            ->where('options.revisions.0.id', $publishedRevision->id)
        );

    $this->actingAs($manager)
        ->post(route('lms.classrooms.curriculum.store', $classroom), [
            'course_revision_id' => $draftRevision->id,
        ])
        ->assertSessionHasErrors('course_revision_id');

    $this->actingAs($manager)
        ->post(route('lms.classrooms.curriculum.store', $classroom), [
            'course_revision_id' => $publishedRevision->id,
            'starts_at' => '2026-06-01',
            'ends_at' => '2026-08-31',
        ])
        ->assertRedirect(route('lms.classrooms.curriculum.index', $classroom));

    $this->assertDatabaseHas('lms_classroom_courses', [
        'classroom_id' => $classroom->id,
        'course_id' => $publishedCourse->id,
        'course_revision_id' => $publishedRevision->id,
        'status' => 'active',
    ]);
});

test('classroom curriculum exposes and applies newer course revision upgrades', function () {
    $company = Company::factory()->create();
    $manager = grantLmsClassroomPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsClassroomUpdate,
    );
    $classroom = Classroom::factory()->create(['company_id' => $company->id]);
    $course = Course::factory()->forCompany($company)->published()->create([
        'title' => 'Versioned Classroom Course',
    ]);
    $firstRevision = CourseRevision::factory()->forCourse($course)->create([
        'revision_no' => 1,
        'title' => 'Initial version',
        'status' => CourseRevisionStatus::Superseded,
        'snapshot_json' => ['course' => ['title' => 'Version 1 title'], 'modules' => []],
    ]);
    $secondRevision = CourseRevision::factory()->forCourse($course)->create([
        'revision_no' => 2,
        'title' => 'Updated version',
        'status' => CourseRevisionStatus::Active,
        'snapshot_json' => ['course' => ['title' => 'Version 2 title'], 'modules' => []],
    ]);
    $curriculum = ClassroomCourse::factory()->forClassroom($classroom)->create([
        'course_id' => $course->id,
        'course_revision_id' => $firstRevision->id,
        'course_snapshot_json' => [
            'course' => ['id' => $course->id, 'title' => 'Version 1 title'],
            'revision' => ['id' => $firstRevision->id, 'revision_no' => 1, 'title' => $firstRevision->title],
            'snapshot' => $firstRevision->snapshot_json,
        ],
    ]);

    $this->actingAs($manager)
        ->get(route('lms.classrooms.curriculum.index', $classroom))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/classrooms/curriculum', false)
            ->where('curriculum.0.id', $curriculum->id)
            ->where('curriculum.0.currentRevisionNo', 1)
            ->where('curriculum.0.latestRevisionNo', 2)
            ->where('curriculum.0.hasNewerRevision', true)
            ->where('curriculum.0.upgradeRevisionId', $secondRevision->id)
        );

    $this->actingAs($manager)
        ->patch(route('lms.classrooms.curriculum.upgrade', [$classroom, $curriculum]), [
            'course_revision_id' => $secondRevision->id,
        ])
        ->assertRedirect(route('lms.classrooms.curriculum.index', $classroom));

    $curriculum->refresh();

    expect($curriculum->course_revision_id)->toBe($secondRevision->id)
        ->and($curriculum->course_snapshot_json['snapshot']['course']['title'])->toBe('Version 2 title');
});

test('classroom curriculum upgrade rejects invalid revision targets', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();
    $manager = grantLmsClassroomPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsClassroomUpdate,
    );
    $classroom = Classroom::factory()->create(['company_id' => $company->id]);
    $course = Course::factory()->forCompany($company)->published()->create();
    $otherCourse = Course::factory()->forCompany($company)->published()->create();
    $currentRevision = CourseRevision::factory()->forCourse($course)->create([
        'revision_no' => 2,
        'status' => CourseRevisionStatus::Active,
    ]);
    $sameRevision = $currentRevision;
    $olderRevision = CourseRevision::factory()->forCourse($course)->create([
        'revision_no' => 1,
        'status' => CourseRevisionStatus::Active,
    ]);
    $differentCourseRevision = CourseRevision::factory()->forCourse($otherCourse)->create([
        'revision_no' => 3,
        'status' => CourseRevisionStatus::Active,
    ]);
    $archivedRevision = CourseRevision::factory()->forCourse($course)->create([
        'revision_no' => 3,
        'status' => CourseRevisionStatus::Archived,
    ]);
    $otherCompanyRevision = CourseRevision::factory()->create([
        'company_id' => $otherCompany->id,
        'revision_no' => 3,
        'status' => CourseRevisionStatus::Active,
    ]);
    $curriculum = ClassroomCourse::factory()->forClassroom($classroom)->create([
        'course_id' => $course->id,
        'course_revision_id' => $currentRevision->id,
        'course_snapshot_json' => [
            'revision' => ['revision_no' => 2],
            'snapshot' => $currentRevision->snapshot_json,
        ],
    ]);

    foreach ([$sameRevision, $olderRevision, $differentCourseRevision, $archivedRevision, $otherCompanyRevision] as $targetRevision) {
        $this->actingAs($manager)
            ->patch(route('lms.classrooms.curriculum.upgrade', [$classroom, $curriculum]), [
                'course_revision_id' => $targetRevision->id,
            ])
            ->assertSessionHasErrors('course_revision_id');
    }

    expect($curriculum->fresh()->course_revision_id)->toBe($currentRevision->id);
});

test('classroom curriculum can update availability reorder and archive attached courses', function () {
    $company = Company::factory()->create();
    $manager = grantLmsClassroomPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsClassroomUpdate,
    );
    $classroom = Classroom::factory()->create(['company_id' => $company->id]);
    $first = ClassroomCourse::factory()->forClassroom($classroom)->create(['display_order' => 1]);
    $second = ClassroomCourse::factory()->forClassroom($classroom)->create(['display_order' => 2]);

    $this->actingAs($manager)
        ->patch(route('lms.classrooms.curriculum.update', [$classroom, $first]), [
            'starts_at' => '2026-06-01',
            'ends_at' => '2026-07-01',
            'status' => 'closed',
        ])
        ->assertRedirect(route('lms.classrooms.curriculum.index', $classroom));

    expect($first->fresh()->status->value)->toBe('closed');

    $this->actingAs($manager)
        ->patch(route('lms.classrooms.curriculum.reorder', $classroom), [
            'items' => [
                ['id' => $first->id, 'display_order' => 2],
                ['id' => $second->id, 'display_order' => 1],
            ],
        ])
        ->assertRedirect(route('lms.classrooms.curriculum.index', $classroom));

    expect($first->fresh()->display_order)->toBe(2)
        ->and($second->fresh()->display_order)->toBe(1);

    $this->actingAs($manager)
        ->post(route('lms.classrooms.curriculum.remove', [$classroom, $first]))
        ->assertRedirect(route('lms.classrooms.curriculum.index', $classroom));

    expect($first->fresh()->status->value)->toBe('archived');
});

test('assignment manager can create and run teacher assignment lifecycle while students cannot grade or manage', function () {
    $company = Company::factory()->create();
    $teacher = grantLmsClassroomPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsAssignmentManage,
        Permission::LmsGradeManage,
    );
    $student = User::factory()->for($company)->create();
    $classroom = Classroom::factory()->create(['company_id' => $company->id]);
    $service = app(ClassroomAssignmentService::class);

    $this->actingAs($teacher);
    app(CompanyContext::class)->set($company);

    $assignment = $service->create($classroom, $teacher, [
        'title' => 'N5 Writing Homework',
        'description' => 'Write a self introduction.',
        'source_type' => 'manual',
        'due_at' => now()->addWeek(),
        'max_score' => 100,
        'pass_score' => 60,
    ]);

    expect($assignment->status->value)->toBe('draft')
        ->and($teacher->can('publish', $assignment))->toBeTrue()
        ->and($student->can('update', $assignment))->toBeFalse();

    $service->publish($assignment);
    expect($assignment->fresh()->status->value)->toBe('published')
        ->and($teacher->can('close', $assignment->fresh()))->toBeTrue();

    $service->close($assignment->fresh());
    expect($assignment->fresh()->status->value)->toBe('closed')
        ->and($teacher->can('reopen', $assignment->fresh()))->toBeTrue();

    $service->archive($assignment->fresh());
    expect($assignment->fresh()->status->value)->toBe('archived');
});

test('teacher assignment management page creates and transitions assignments', function () {
    $company = Company::factory()->create();
    $teacher = grantLmsClassroomPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsAssignmentManage,
    );
    $classroom = Classroom::factory()->create(['company_id' => $company->id]);
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Existing Homework',
    ]);
    $dueAt = now()->addWeek();

    $this->actingAs($teacher)
        ->get(route('lms.classrooms.assignments.index', $classroom))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/classrooms/assignments', false)
            ->where('classroom.id', $classroom->id)
            ->where('assignments.0.id', $assignment->id)
            ->where('defaults.source_type', 'manual')
        );

    $this->actingAs($teacher)
        ->post(route('lms.classrooms.assignments.store', $classroom), [
            'title' => 'N5 Listening Homework',
            'description' => 'Listen and answer.',
            'source_type' => 'manual',
            'due_at' => $dueAt->toDateTimeString(),
            'max_score' => 100,
            'pass_score' => 60,
        ])
        ->assertRedirect(route('lms.classrooms.assignments.index', $classroom));

    $created = ClassroomAssignment::query()
        ->where('classroom_id', $classroom->id)
        ->where('title', 'N5 Listening Homework')
        ->firstOrFail();
    expect($created->due_at?->toDateString())->toBe($dueAt->toDateString());

    $this->actingAs($teacher)
        ->post(route('lms.classrooms.assignments.publish', [$classroom, $created]))
        ->assertRedirect(route('lms.classrooms.assignments.index', $classroom));

    expect($created->fresh()->status->value)->toBe('published');
});

test('grade manager can update and return learner feedback from gradebook', function () {
    $company = Company::factory()->create();
    $teacher = grantLmsClassroomPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsGradeManage,
    );
    $learner = User::factory()->for($company)->create([
        'name' => 'Taro Learner',
        'email' => 'taro@gmail.com',
    ]);
    $classroom = Classroom::factory()->create(['company_id' => $company->id]);
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create();
    $submission = Submission::factory()->forAssignment($assignment, $learner)->create();
    $grade = AssignmentGrade::factory()->forSubmission($submission)->create();

    $this->actingAs($teacher)
        ->get(route('lms.classrooms.gradebook.index', $classroom))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/classrooms/gradebook', false)
            ->where('grades.0.id', $grade->id)
            ->where('grades.0.learnerEmail', 'taro@gmail.com')
        );

    $this->actingAs($teacher)
        ->patch(route('lms.classrooms.gradebook.update', [$classroom, $grade]), [
            'score' => 88,
            'max_score' => 100,
            'feedback_md' => 'Good listening comprehension.',
        ])
        ->assertRedirect(route('lms.classrooms.gradebook.index', $classroom));

    expect($grade->fresh()->status->value)->toBe('graded')
        ->and($grade->fresh()->graded_by)->toBe($teacher->id);

    $this->actingAs($teacher)
        ->post(route('lms.classrooms.gradebook.return-feedback', [$classroom, $grade]))
        ->assertRedirect(route('lms.classrooms.gradebook.index', $classroom));

    expect($grade->fresh()->status->value)->toBe('returned')
        ->and($grade->fresh()->returned_by)->toBe($teacher->id);
});
