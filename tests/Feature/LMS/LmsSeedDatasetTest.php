<?php

use Database\Seeders\DatabaseSeeder;
use Database\Seeders\LmsAdvancedJapaneseClassSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\Core\Support\Uuid\Uuid7;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomMember;

test('lms seed dataset covers every lms table', function () {
    $this->seed(DatabaseSeeder::class);

    $tables = lmsSeedExpectedTables();

    foreach ($tables as $table) {
        expect(Schema::hasTable($table))->toBeTrue("Missing LMS table [{$table}].")
            ->and(DB::table($table)->count())->toBeGreaterThan(0, "LMS seed table [{$table}] has no rows.");
    }

    expect($tables)->toHaveCount(52);
});

test('lms seed dataset covers japanese classroom backend states', function () {
    $this->seed(DatabaseSeeder::class);

    $checkpointQuizSnapshot = lmsSeedQuizVersionSnapshot('quiz_version_checkpoint');

    expect(DB::table('lms_courses')->where('slug', 'japanese-n5-foundation')->where('status', 'published')->count())->toBe(1)
        ->and(DB::table('lms_courses')->where('slug', 'japanese-n4-bridge')->where('status', 'draft')->count())->toBe(1)
        ->and(DB::table('lms_courses')->where('slug', 'japanese-n5-practice-pack')->where('status', 'published')->count())->toBe(1)
        ->and(DB::table('lms_classrooms')->where('code', 'JPN-N5-MORNING')->where('status', 'active')->count())->toBe(1)
        ->and(DB::table('lms_classrooms')->where('code', 'JPN-N5-EVENING-ARCHIVED')->where('status', 'archived')->count())->toBe(1)
        ->and(DB::table('lms_classroom_courses')
            ->join('lms_classrooms', 'lms_classroom_courses.classroom_id', '=', 'lms_classrooms.id')
            ->where('lms_classrooms.code', 'JPN-N5-LAB')
            ->where('lms_classroom_courses.status', 'active')
            ->count())->toBe(2)
        ->and(DB::table('lms_classroom_invitations')->where('status', 'pending')->count())->toBe(1)
        ->and(DB::table('lms_classroom_invitations')->where('status', 'accepted')->count())->toBe(1)
        ->and(DB::table('lms_submissions')->where('status', 'returned')->count())->toBe(2)
        ->and(DB::table('lms_submissions')->where('status', 'submitted')->count())->toBe(1)
        ->and(DB::table('lms_question_levels')->count())->toBe(5)
        ->and(DB::table('lms_question_topics')->count())->toBe(11)
        ->and(DB::table('lms_question_bank_questions')->distinct('question_type')->count('question_type'))->toBe(12)
        ->and(DB::table('lms_quizzes')->distinct('quiz_type')->count('quiz_type'))->toBe(7)
        ->and(DB::table('lms_quiz_question_items')->where('item_type', 'question_pool')->count())->toBe(1)
        ->and($checkpointQuizSnapshot)->toHaveKeys(['quiz', 'settings', 'items'])
        ->and($checkpointQuizSnapshot['items'])->toHaveCount(2)
        ->and(DB::table('lms_quiz_attempts')->where('source_type', 'lesson')->where('status', 'graded')->whereNotNull('lesson_id')->count())->toBe(1)
        ->and(DB::table('lms_quiz_attempts')->where('source_type', 'assignment')->where('status', 'submitted')->whereNotNull('assignment_id')->count())->toBe(1)
        ->and(DB::table('lms_quiz_attempt_answers')->where('is_answered', true)->count())->toBe(4)
        ->and(DB::table('lms_assignment_grades')->whereNotNull('quiz_attempt_id')->where('status', 'pending')->count())->toBe(1)
        ->and(DB::table('lms_learner_engagement_summaries')->where('risk_level', 'high')->count())->toBe(1)
        ->and(DB::table('lms_report_snapshots')->where('report_type', 'classroom_progress')->where('status', 'ready')->count())->toBe(1);
});

test('lms seed dataset covers advanced japanese large classroom requirements', function () {
    $this->seed(DatabaseSeeder::class);

    $classroomId = DB::table('lms_classrooms')->where('code', 'JPN-ADV-N2N1-2026')->value('id');
    $courseIds = DB::table('lms_classroom_courses')
        ->join('lms_classrooms', 'lms_classroom_courses.classroom_id', '=', 'lms_classrooms.id')
        ->where('lms_classrooms.code', 'JPN-ADV-N2N1-2026')
        ->where('lms_classroom_courses.status', 'active')
        ->orderBy('lms_classroom_courses.display_order')
        ->pluck('lms_classroom_courses.course_id');
    $quizIds = DB::table('lms_lesson_quiz_bindings')
        ->join('lms_lessons', 'lms_lesson_quiz_bindings.lesson_id', '=', 'lms_lessons.id')
        ->whereIn('lms_lessons.course_id', $courseIds)
        ->pluck('lms_lesson_quiz_bindings.quiz_id');
    $flashcardBindings = DB::table('lms_lesson_flashcard_bindings')
        ->join('lms_lessons', 'lms_lesson_flashcard_bindings.lesson_id', '=', 'lms_lessons.id')
        ->whereIn('lms_lessons.course_id', $courseIds)
        ->select('lms_lesson_flashcard_bindings.flashcard_snapshot_json')
        ->get();
    $studentMemberCount = DB::table('lms_classroom_members')
        ->where('classroom_id', $classroomId)
        ->where('position_code', 'student')
        ->count();
    $studentCodes = DB::table('lms_classroom_members')
        ->where('classroom_id', $classroomId)
        ->where('position_code', 'student')
        ->orderBy('student_code')
        ->pluck('student_code');
    $allStudentCodes = DB::table('lms_classroom_members')
        ->whereNotNull('student_code')
        ->pluck('student_code');

    expect($studentMemberCount)->toBeGreaterThanOrEqual(100)
        ->and($studentMemberCount)->toBeLessThanOrEqual(160)
        ->and($studentCodes->filter()->count())->toBe($studentMemberCount)
        ->and($studentCodes->unique()->count())->toBe($studentMemberCount)
        ->and($allStudentCodes->unique()->count())->toBe($allStudentCodes->count())
        ->and($studentCodes->first())->toBe('STU-001')
        ->and($studentCodes->last())->toBe('STU-121')
        ->and($courseIds)->toHaveCount(5)
        ->and(DB::table('lms_lessons')->whereIn('course_id', $courseIds)->count())->toBe(60)
        ->and($quizIds)->toHaveCount(10)
        ->and($flashcardBindings)->toHaveCount(10);

    foreach ($courseIds as $courseId) {
        expect(DB::table('lms_course_modules')->where('course_id', $courseId)->count())->toBe(1)
            ->and(DB::table('lms_lessons')->where('course_id', $courseId)->count())->toBeGreaterThanOrEqual(12);
    }

    foreach ($quizIds as $quizId) {
        $questionCount = DB::table('lms_quiz_question_items')->where('quiz_id', $quizId)->count();

        expect($questionCount)->toBeGreaterThanOrEqual(20)
            ->and($questionCount)->toBeLessThanOrEqual(60);
    }

    foreach ($flashcardBindings as $binding) {
        $cardCount = count(lmsSeedJsonArray($binding->flashcard_snapshot_json)['cards'] ?? []);

        expect($cardCount)->toBeGreaterThanOrEqual(20)
            ->and($cardCount)->toBeLessThanOrEqual(40);
    }
});

test('advanced japanese seed skips admin assignment when admin email does not exist', function () {
    $this->seed(LmsAdvancedJapaneseClassSeeder::class);

    $classroomId = DB::table('lms_classrooms')->where('code', 'JPN-ADV-N2N1-2026')->value('id');

    expect(User::query()->where('email', 'admin@example.com')->exists())->toBeFalse()
        ->and(DB::table('lms_classroom_courses')
            ->where('classroom_id', $classroomId)
            ->where('status', 'active')
            ->count())->toBe(5)
        ->and(DB::table('lms_classroom_members')
            ->where('classroom_id', $classroomId)
            ->where('position_code', 'student')
            ->count())->toBe(120)
        ->and(DB::table('lms_classroom_members')
            ->where('classroom_id', $classroomId)
            ->where('position_code', 'student')
            ->whereNotNull('student_code')
            ->count())->toBe(120)
        ->and(DB::table('lms_classroom_members')
            ->where('classroom_id', $classroomId)
            ->where('position_code', 'student')
            ->orderBy('student_code')
            ->value('student_code'))->toBe('STU-001')
        ->and(DB::table('lms_classroom_members')
            ->where('id', Uuid7::forSeed('lms-advanced-japanese-class-demo', 'member_advanced_admin'))
            ->count())->toBe(0)
        ->and(DB::table('lms_enrollments')
            ->where('id', Uuid7::forSeed('lms-advanced-japanese-class-demo', 'enrollment_advanced_admin'))
            ->count())->toBe(0)
        ->and(DB::table('lms_progress')
            ->where('id', Uuid7::forSeed('lms-advanced-japanese-class-demo', 'progress_advanced_admin'))
            ->count())->toBe(0);
});

test('assign student codes command repairs existing classroom members', function () {
    $company = Company::factory()->create();
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'code' => 'CMD-STUDENT-CODES',
    ]);
    $otherClassroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'code' => 'CMD-OTHER-STUDENT-CODES',
    ]);
    $otherStudent = User::factory()->create(['company_id' => $company->id]);

    ClassroomMember::factory()->forClassroom($otherClassroom)->create([
        'user_id' => $otherStudent->id,
        'student_code' => 'STU-001',
        'position_code' => ClassroomPosition::Student,
        'status' => ClassroomMemberStatus::Active,
    ]);

    for ($number = 1; $number <= 3; $number++) {
        $student = User::factory()->create(['company_id' => $company->id]);

        ClassroomMember::factory()->forClassroom($classroom)->create([
            'user_id' => $student->id,
            'student_code' => $number === 1 ? 'STU-010' : null,
            'position_code' => ClassroomPosition::Student,
            'status' => ClassroomMemberStatus::Active,
            'joined_at' => now()->addMinutes($number),
        ]);
    }

    $this->artisan('lms:assign-student-codes', ['--classroom' => 'CMD-STUDENT-CODES'])
        ->assertSuccessful();

    expect(ClassroomMember::query()
        ->where('classroom_id', $classroom->id)
        ->where('position_code', ClassroomPosition::Student)
        ->orderBy('joined_at')
        ->pluck('student_code')
        ->all())->toBe(['STU-010', 'STU-002', 'STU-003']);

    $this->artisan('lms:assign-student-codes', ['--classroom' => 'CMD-STUDENT-CODES', '--overwrite' => true])
        ->assertSuccessful();

    expect(ClassroomMember::query()
        ->where('classroom_id', $classroom->id)
        ->where('position_code', ClassroomPosition::Student)
        ->orderBy('joined_at')
        ->pluck('student_code')
        ->all())->toBe(['STU-002', 'STU-003', 'STU-004']);
});

test('lms seed dataset supports direct learners without a company', function () {
    $this->seed(DatabaseSeeder::class);

    $directLearner = User::query()->where('email', 'direct.jlpt@example.com')->firstOrFail();

    expect($directLearner->company_id)->toBeNull()
        ->and(DB::table('lms_enrollments')->where('user_id', $directLearner->id)->whereNull('company_id')->where('source_type', 'direct')->count())->toBe(1)
        ->and(DB::table('lms_progress')->where('user_id', $directLearner->id)->whereNull('company_id')->whereNull('classroom_id')->count())->toBe(1);
});

test('lms seed dataset is idempotent', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $classroomId = DB::table('lms_classrooms')->where('code', 'JPN-N5-MORNING')->value('id');

    expect(DB::table('lms_courses')->where('slug', 'japanese-n5-foundation')->count())->toBe(1)
        ->and(DB::table('lms_courses')->where('slug', 'japanese-n5-practice-pack')->count())->toBe(1)
        ->and(DB::table('lms_courses')->where('slug', 'advanced-japanese-n2-n1-intensive')->count())->toBe(1)
        ->and(DB::table('lms_classroom_courses')
            ->join('lms_classrooms', 'lms_classroom_courses.classroom_id', '=', 'lms_classrooms.id')
            ->where('lms_classrooms.code', 'JPN-ADV-N2N1-2026')
            ->where('lms_classroom_courses.status', 'active')
            ->count())->toBe(5)
        ->and(DB::table('lms_classrooms')->where('code', 'JPN-N5-MORNING')->count())->toBe(1)
        ->and(DB::table('lms_classroom_members')->where('classroom_id', $classroomId)->count())->toBe(9)
        ->and(DB::table('lms_classrooms')->where('code', 'JPN-ADV-N2N1-2026')->count())->toBe(1)
        ->and(DB::table('lms_enrollments')->count())->toBe(613)
        ->and(DB::table('lms_progress')->count())->toBe(613)
        ->and(DB::table('lms_quiz_attempts')->count())->toBe(2)
        ->and(DB::table('lms_quiz_attempt_answers')->count())->toBe(4);
});

/**
 * @return list<string>
 */
function lmsSeedExpectedTables(): array
{
    return [
        'lms_assignment_grades',
        'lms_bookmarks',
        'lms_checkin_responses',
        'lms_checkins',
        'lms_classroom_assignments',
        'lms_classroom_courses',
        'lms_classroom_invitations',
        'lms_classroom_members',
        'lms_classroom_stats',
        'lms_classrooms',
        'lms_course_modules',
        'lms_course_revisions',
        'lms_course_stats',
        'lms_courses',
        'lms_engagement_alerts',
        'lms_engagement_events',
        'lms_engagement_rules',
        'lms_enrollments',
        'lms_feedback_templates',
        'lms_learner_engagement_summaries',
        'lms_learner_stats',
        'lms_learning_recommendations',
        'lms_lesson_attempts',
        'lms_lesson_embeds',
        'lms_lesson_flashcard_bindings',
        'lms_lesson_quiz_bindings',
        'lms_lesson_slideshow_bindings',
        'lms_lesson_texts',
        'lms_lessons',
        'lms_media_assets',
        'lms_media_attachments',
        'lms_notes',
        'lms_progress',
        'lms_question_bank_questions',
        'lms_question_levels',
        'lms_question_subjects',
        'lms_question_topics',
        'lms_question_versions',
        'lms_quiz_attempt_answers',
        'lms_quiz_attempts',
        'lms_quiz_question_items',
        'lms_quiz_sections',
        'lms_quiz_settings',
        'lms_quiz_versions',
        'lms_quizzes',
        'lms_reminders',
        'lms_report_snapshots',
        'lms_rubric_criteria',
        'lms_rubrics',
        'lms_submission_files',
        'lms_submission_reviews',
        'lms_submissions',
    ];
}

/**
 * @return array<string, mixed>
 */
function lmsSeedQuizVersionSnapshot(string $seedKey): array
{
    $id = Uuid7::forSeed('lms-japanese-class-demo', $seedKey);
    $snapshot = DB::table('lms_quiz_versions')->where('id', $id)->value('snapshot_json');

    if (is_string($snapshot)) {
        $decoded = json_decode($snapshot, true, flags: JSON_THROW_ON_ERROR);

        return is_array($decoded) ? $decoded : [];
    }

    return is_array($snapshot) ? $snapshot : [];
}

/**
 * @return array<int|string, mixed>
 */
function lmsSeedJsonArray(mixed $value): array
{
    if (is_string($value)) {
        $decoded = json_decode($value, true, flags: JSON_THROW_ON_ERROR);

        return is_array($decoded) ? $decoded : [];
    }

    return is_array($value) ? $value : [];
}
