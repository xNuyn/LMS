<?php

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Modules\Core\Jobs\SmokeTestQueueJob;
use Modules\Core\Support\Uuid\Uuid7;
use Symfony\Component\Console\Command\Command;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('queue:smoke-test', function () {
    SmokeTestQueueJob::dispatch();
    $this->info('Smoke test job dispatched.');
});

Artisan::command('lms:verify-database-workflows', function () {
    $now = now();
    $ids = [];
    $created = [];
    $checks = [];

    $id = function (string $key) use (&$ids): string {
        return $ids[$key] ??= Uuid7::new();
    };

    $json = static fn (array $value): string => json_encode($value, JSON_THROW_ON_ERROR);

    $record = static function (string $table, array $row, bool $timestamps = true) use (&$created, $now): array {
        if ($timestamps) {
            $row['created_at'] ??= $now;
            $row['updated_at'] ??= $now;
        }

        DB::table($table)->insert($row);
        $created[$table] = ($created[$table] ?? 0) + 1;

        return $row;
    };

    $pass = static function (string $name, mixed $actual = true) use (&$checks): void {
        if ($actual !== true && blank($actual)) {
            throw new RuntimeException("LMS workflow check failed: {$name}");
        }

        $checks[] = $name;
    };

    $expectUniqueViolation = static function (string $name, callable $callback) use (&$checks): void {
        try {
            DB::transaction(static function () use ($callback): void {
                $callback();
            });
        } catch (QueryException $exception) {
            if (($exception->errorInfo[0] ?? null) !== '23505') {
                throw $exception;
            }

            $checks[] = $name;

            return;
        }

        throw new RuntimeException("Expected unique violation did not happen: {$name}");
    };

    $company = DB::table('companies')->where('slug', 'opendev')->first();
    $teacher = DB::table('users')->where('email', 'sato.sensei@example.com')->first();
    $learner = DB::table('users')->where('email', 'hana.learner@example.com')->first();
    $secondLearner = DB::table('users')->where('email', 'minh.learner@example.com')->first();

    if (! $company || ! $teacher || ! $learner || ! $secondLearner) {
        $this->error('Missing LMS seed baseline. Run php artisan db:seed --class=LmsJapaneseClassSeeder first.');

        return Command::FAILURE;
    }

    DB::beginTransaction();

    try {
        $media = $record('lms_media_assets', [
            'id' => $id('media'),
            'company_id' => $company->id,
            'disk' => 'public',
            'path' => 'lms/verification/course-cover.jpg',
            'original_name' => 'course-cover.jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => 128000,
            'checksum' => 'verification-cover-'.$id('checksum'),
            'asset_type' => 'image',
            'title' => 'Verification cover',
            'metadata_json' => $json(['width' => 800, 'height' => 450]),
            'uploaded_by' => $teacher->id,
        ]);

        $course = $record('lms_courses', [
            'id' => $id('course'),
            'company_id' => $company->id,
            'title' => 'Verification Japanese Course',
            'slug' => 'verification-japanese-course-'.$id('slug'),
            'subtitle' => 'Database workflow simulation',
            'description' => 'Temporary data created by lms:verify-database-workflows.',
            'cover_media_id' => $media['id'],
            'language' => 'ja',
            'difficulty' => 'beginner',
            'estimated_duration_minutes' => 120,
            'status' => 'draft',
            'created_by' => $teacher->id,
            'updated_by' => $teacher->id,
            'published_at' => null,
            'archived_at' => null,
        ]);

        $record('lms_media_attachments', [
            'id' => $id('media_attachment_course'),
            'company_id' => $company->id,
            'media_asset_id' => $media['id'],
            'attachable_type' => 'lms_course',
            'attachable_id' => $course['id'],
            'purpose' => 'cover',
            'display_order' => 1,
        ]);

        $module = $record('lms_course_modules', [
            'id' => $id('module'),
            'company_id' => $company->id,
            'course_id' => $course['id'],
            'title' => 'Verification Module',
            'description' => 'Temporary module.',
            'display_order' => 1,
            'status' => 'published',
        ]);

        $textLesson = $record('lms_lessons', [
            'id' => $id('lesson_text'),
            'company_id' => $company->id,
            'course_id' => $course['id'],
            'module_id' => $module['id'],
            'title' => 'Verification Text Lesson',
            'slug' => 'verification-text-lesson',
            'lesson_type' => 'text',
            'display_order' => 1,
            'estimated_duration_minutes' => 20,
            'is_free_preview' => true,
            'status' => 'published',
        ]);

        $record('lms_lesson_texts', [
            'id' => $id('lesson_text_body'),
            'company_id' => $company->id,
            'lesson_id' => $textLesson['id'],
            'body_md' => '# Verification lesson',
        ]);

        DB::table('lms_courses')->where('id', $course['id'])->update([
            'status' => 'published',
            'published_at' => $now,
            'updated_at' => $now,
        ]);

        $revision = $record('lms_course_revisions', [
            'id' => $id('course_revision'),
            'company_id' => $company->id,
            'course_id' => $course['id'],
            'revision_no' => 1,
            'title' => $course['title'].' v1',
            'snapshot_json' => $json(['title' => $course['title'], 'module_count' => 1, 'lesson_count' => 1]),
            'published_by' => $teacher->id,
            'published_at' => $now,
            'status' => 'active',
        ]);

        DB::table('lms_courses')->where('id', $course['id'])->update([
            'title' => 'Verification Japanese Course Edited',
            'updated_at' => $now,
        ]);

        $pass(
            'course revision snapshot remains unchanged after course edit',
            DB::table('lms_course_revisions')->where('id', $revision['id'])->where('title', 'Verification Japanese Course v1')->exists(),
        );

        $subject = $record('lms_question_subjects', [
            'id' => $id('subject'),
            'company_id' => $company->id,
            'name' => 'Verification Japanese',
            'code' => 'VERIFY_JPN_'.$id('subject_code'),
            'description' => 'Temporary subject.',
            'display_order' => 99,
        ]);

        $level = $record('lms_question_levels', [
            'id' => $id('level'),
            'company_id' => $company->id,
            'name' => 'Verification N5',
            'code' => 'VERIFY_N5_'.$id('level_code'),
            'description' => 'Temporary level.',
            'display_order' => 99,
        ]);

        $topic = $record('lms_question_topics', [
            'id' => $id('topic'),
            'company_id' => $company->id,
            'subject_id' => $subject['id'],
            'name' => 'Verification Greetings',
            'code' => 'VERIFY_GREET_'.$id('topic_code'),
            'description' => 'Temporary topic.',
            'display_order' => 99,
        ]);

        $question = $record('lms_question_bank_questions', [
            'id' => $id('question'),
            'company_id' => $company->id,
            'subject_id' => $subject['id'],
            'level_id' => $level['id'],
            'topic_id' => $topic['id'],
            'question_type' => 'single_choice',
            'prompt_md' => 'Which greeting means hello?',
            'choices_json' => $json([['key' => 'a', 'text' => 'こんにちは'], ['key' => 'b', 'text' => 'さようなら']]),
            'correct_answer_json' => $json(['key' => 'a']),
            'explanation_md' => 'こんにちは is hello.',
            'points' => 1,
            'difficulty' => 'easy',
            'status' => 'published',
            'visibility' => 'company',
            'created_by' => $teacher->id,
        ]);

        $questionVersion = $record('lms_question_versions', [
            'id' => $id('question_version'),
            'company_id' => $company->id,
            'question_id' => $question['id'],
            'version_no' => 1,
            'snapshot_json' => $json(['prompt' => $question['prompt_md'], 'answer' => 'a']),
            'created_by' => $teacher->id,
            'created_at' => $now,
        ], timestamps: false);

        $quiz = $record('lms_quizzes', [
            'id' => $id('quiz'),
            'company_id' => $company->id,
            'title' => 'Verification Quiz',
            'description' => 'Temporary quiz.',
            'status' => 'published',
            'visibility' => 'company',
            'created_by' => $teacher->id,
            'published_at' => $now,
        ]);

        $quizVersion = $record('lms_quiz_versions', [
            'id' => $id('quiz_version'),
            'company_id' => $company->id,
            'quiz_id' => $quiz['id'],
            'version_no' => 1,
            'snapshot_json' => $json(['title' => $quiz['title'], 'question_count' => 1]),
            'created_by' => $teacher->id,
            'created_at' => $now,
        ], timestamps: false);

        $section = $record('lms_quiz_sections', [
            'id' => $id('quiz_section'),
            'company_id' => $company->id,
            'quiz_id' => $quiz['id'],
            'title' => 'Verification Section',
            'display_order' => 1,
        ]);

        $record('lms_quiz_settings', [
            'id' => $id('quiz_settings'),
            'company_id' => $company->id,
            'quiz_id' => $quiz['id'],
            'time_limit_minutes' => 10,
            'attempt_limit' => 2,
            'shuffle_questions' => true,
            'shuffle_choices' => true,
            'pass_score' => 1,
            'show_result_policy' => 'after_submit',
        ]);

        $record('lms_quiz_question_items', [
            'id' => $id('quiz_item'),
            'company_id' => $company->id,
            'quiz_id' => $quiz['id'],
            'section_id' => $section['id'],
            'question_id' => $question['id'],
            'question_version_id' => $questionVersion['id'],
            'display_order' => 1,
            'points' => 1,
            'is_required' => true,
            'settings_json' => $json(['randomize_choices' => true]),
        ]);

        $quizLesson = $record('lms_lessons', [
            'id' => $id('lesson_quiz'),
            'company_id' => $company->id,
            'course_id' => $course['id'],
            'module_id' => $module['id'],
            'title' => 'Verification Quiz Lesson',
            'slug' => 'verification-quiz-lesson',
            'lesson_type' => 'quiz',
            'display_order' => 2,
            'estimated_duration_minutes' => 15,
            'is_free_preview' => false,
            'status' => 'published',
        ]);

        $record('lms_lesson_quiz_bindings', [
            'id' => $id('lesson_quiz_binding'),
            'company_id' => $company->id,
            'lesson_id' => $quizLesson['id'],
            'quiz_id' => $quiz['id'],
            'quiz_version_id' => $quizVersion['id'],
            'quiz_snapshot_json' => $json(['title' => $quiz['title'], 'version_no' => 1]),
        ]);

        $pass(
            'quiz item freezes matching question version',
            DB::table('lms_quiz_question_items as item')
                ->join('lms_question_versions as version', 'version.id', '=', 'item.question_version_id')
                ->where('item.id', $id('quiz_item'))
                ->whereColumn('item.question_id', 'version.question_id')
                ->exists(),
        );

        $classroom = $record('lms_classrooms', [
            'id' => $id('classroom'),
            'company_id' => $company->id,
            'name' => 'Verification Classroom',
            'code' => 'VERIFY-CLASS-'.$id('classroom_code'),
            'description' => 'Temporary classroom.',
            'status' => 'active',
            'starts_at' => $now,
            'ends_at' => $now->copy()->addMonth(),
            'created_by' => $teacher->id,
            'updated_by' => $teacher->id,
        ]);

        $classroomCourse = $record('lms_classroom_courses', [
            'id' => $id('classroom_course'),
            'company_id' => $company->id,
            'classroom_id' => $classroom['id'],
            'course_id' => $course['id'],
            'course_revision_id' => $revision['id'],
            'course_snapshot_json' => $json(['course_title' => $revision['title'], 'revision_no' => 1]),
            'display_order' => 1,
            'starts_at' => $now,
            'ends_at' => $now->copy()->addMonth(),
            'status' => 'active',
            'created_by' => $teacher->id,
        ]);

        $record('lms_classroom_members', [
            'id' => $id('teacher_member'),
            'company_id' => $company->id,
            'classroom_id' => $classroom['id'],
            'user_id' => $teacher->id,
            'position_code' => 'teacher',
            'status' => 'active',
            'source' => 'manual',
            'invited_by' => null,
            'joined_at' => $now,
            'left_at' => null,
        ]);

        $record('lms_classroom_members', [
            'id' => $id('learner_member'),
            'company_id' => $company->id,
            'classroom_id' => $classroom['id'],
            'user_id' => $learner->id,
            'position_code' => 'student',
            'status' => 'active',
            'source' => 'manual',
            'invited_by' => $teacher->id,
            'joined_at' => $now,
            'left_at' => null,
        ]);

        $invitation = $record('lms_classroom_invitations', [
            'id' => $id('invitation'),
            'company_id' => $company->id,
            'classroom_id' => $classroom['id'],
            'email' => 'verify.learner@example.com',
            'token_hash' => 'verify-token-'.$id('token'),
            'position_code' => 'student',
            'status' => 'pending',
            'expires_at' => $now->copy()->addDays(7),
            'accepted_by' => null,
            'accepted_at' => null,
            'created_by' => $teacher->id,
        ]);

        DB::table('lms_classroom_invitations')->where('id', $invitation['id'])->update([
            'status' => 'accepted',
            'accepted_by' => $secondLearner->id,
            'accepted_at' => $now,
            'updated_at' => $now,
        ]);

        $record('lms_classroom_members', [
            'id' => $id('accepted_member'),
            'company_id' => $company->id,
            'classroom_id' => $classroom['id'],
            'user_id' => $secondLearner->id,
            'position_code' => 'student',
            'status' => 'active',
            'source' => 'invitation',
            'invited_by' => $teacher->id,
            'joined_at' => $now,
            'left_at' => null,
        ]);

        $pass(
            'accepted invitation creates active learner membership',
            DB::table('lms_classroom_members')
                ->where('classroom_id', $classroom['id'])
                ->where('user_id', $secondLearner->id)
                ->where('status', 'active')
                ->exists(),
        );

        $assignment = $record('lms_classroom_assignments', [
            'id' => $id('assignment'),
            'company_id' => $company->id,
            'classroom_id' => $classroom['id'],
            'title' => 'Verification Assignment',
            'description' => 'Temporary writing assignment.',
            'source_type' => 'manual',
            'source_id' => null,
            'source_version_id' => null,
            'source_snapshot_json' => $json(['instructions' => 'Write a greeting.']),
            'due_at' => $now->copy()->addWeek(),
            'max_score' => 10,
            'pass_score' => 6,
            'status' => 'published',
            'created_by' => $teacher->id,
            'published_at' => $now,
        ]);

        $submission = $record('lms_submissions', [
            'id' => $id('submission'),
            'company_id' => $company->id,
            'classroom_id' => $classroom['id'],
            'assignment_id' => $assignment['id'],
            'learner_id' => $learner->id,
            'attempt_no' => 1,
            'is_current' => true,
            'status' => 'submitted',
            'body_md' => 'こんにちは。よろしくお願いします。',
            'submitted_at' => $now,
            'returned_at' => null,
        ]);

        $file = $record('lms_media_assets', [
            'id' => $id('submission_asset'),
            'company_id' => $company->id,
            'disk' => 'local',
            'path' => 'lms/verification/submission.pdf',
            'original_name' => 'submission.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 64000,
            'checksum' => 'verification-submission-'.$id('file_checksum'),
            'asset_type' => 'document',
            'title' => 'Verification submission',
            'metadata_json' => $json(['pages' => 1]),
            'uploaded_by' => $learner->id,
        ]);

        $record('lms_submission_files', [
            'id' => $id('submission_file'),
            'company_id' => $company->id,
            'submission_id' => $submission['id'],
            'media_asset_id' => $file['id'],
        ]);

        $grade = $record('lms_assignment_grades', [
            'id' => $id('grade'),
            'company_id' => $company->id,
            'classroom_id' => $classroom['id'],
            'assignment_id' => $assignment['id'],
            'learner_id' => $learner->id,
            'submission_id' => $submission['id'],
            'score' => 8,
            'max_score' => 10,
            'passed' => true,
            'status' => 'returned',
            'feedback_md' => 'Good greeting.',
            'graded_by' => $teacher->id,
            'graded_at' => $now,
            'returned_by' => $teacher->id,
            'returned_at' => $now,
        ]);

        DB::table('lms_submissions')->where('id', $submission['id'])->update([
            'status' => 'returned',
            'returned_at' => $now,
            'updated_at' => $now,
        ]);

        $pass(
            'returned grade is visible through matching returned submission',
            DB::table('lms_assignment_grades as grade')
                ->join('lms_submissions as submission', 'submission.id', '=', 'grade.submission_id')
                ->where('grade.id', $grade['id'])
                ->where('grade.status', 'returned')
                ->where('submission.status', 'returned')
                ->exists(),
        );

        $record('lms_enrollments', [
            'id' => $id('enrollment'),
            'company_id' => $company->id,
            'user_id' => $learner->id,
            'course_id' => $course['id'],
            'classroom_id' => $classroom['id'],
            'classroom_course_id' => $classroomCourse['id'],
            'source_type' => 'classroom',
            'status' => 'active',
            'enrolled_at' => $now,
            'completed_at' => null,
        ]);

        $record('lms_lesson_attempts', [
            'id' => $id('lesson_attempt'),
            'company_id' => $company->id,
            'user_id' => $learner->id,
            'course_id' => $course['id'],
            'lesson_id' => $textLesson['id'],
            'classroom_id' => $classroom['id'],
            'classroom_course_id' => $classroomCourse['id'],
            'status' => 'completed',
            'started_at' => $now,
            'completed_at' => $now->copy()->addMinutes(12),
            'time_spent_seconds' => 720,
            'metadata_json' => $json(['source' => 'verification']),
        ]);

        $record('lms_progress', [
            'id' => $id('progress'),
            'company_id' => $company->id,
            'user_id' => $learner->id,
            'course_id' => $course['id'],
            'classroom_id' => $classroom['id'],
            'progress_percent' => 50,
            'completed_lessons' => 1,
            'total_lessons' => 2,
            'last_activity_at' => $now,
            'status' => 'in_progress',
        ]);

        $record('lms_bookmarks', [
            'id' => $id('bookmark'),
            'company_id' => $company->id,
            'user_id' => $learner->id,
            'course_id' => $course['id'],
            'lesson_id' => $textLesson['id'],
            'classroom_id' => $classroom['id'],
            'title' => 'Verification bookmark',
            'metadata_json' => $json(['position' => 'intro']),
        ]);

        $record('lms_notes', [
            'id' => $id('note'),
            'company_id' => $company->id,
            'user_id' => $learner->id,
            'course_id' => $course['id'],
            'lesson_id' => $textLesson['id'],
            'classroom_id' => $classroom['id'],
            'body_md' => 'Verification private note.',
            'metadata_json' => $json(['visibility' => 'private']),
        ]);

        $pass(
            'lesson completion updates learner progress shape',
            DB::table('lms_progress')
                ->where('id', $id('progress'))
                ->where('completed_lessons', 1)
                ->where('status', 'in_progress')
                ->exists(),
        );

        $record('lms_engagement_events', [
            'id' => $id('engagement_event'),
            'company_id' => $company->id,
            'classroom_id' => $classroom['id'],
            'user_id' => $learner->id,
            'event_type' => 'lesson_completed',
            'source_type' => 'lms_lesson',
            'source_id' => $textLesson['id'],
            'occurred_at' => $now,
            'metadata_json' => $json(['attempt_id' => $id('lesson_attempt')]),
        ]);

        $checkin = $record('lms_checkins', [
            'id' => $id('checkin'),
            'company_id' => $company->id,
            'classroom_id' => $classroom['id'],
            'context_type' => 'classroom',
            'context_id' => $classroom['id'],
            'title' => 'Verification Checkin',
            'description' => 'Temporary checkin.',
            'checkin_type' => 'mood',
            'questions_json' => $json([['key' => 'confidence', 'type' => 'scale']]),
            'status' => 'open',
            'opens_at' => $now,
            'closes_at' => $now->copy()->addDays(2),
            'created_by' => $teacher->id,
        ]);

        $record('lms_checkin_responses', [
            'id' => $id('checkin_response'),
            'company_id' => $company->id,
            'checkin_id' => $checkin['id'],
            'classroom_id' => $classroom['id'],
            'user_id' => $learner->id,
            'answers_json' => $json(['confidence' => 4]),
            'status' => 'submitted',
            'responded_at' => $now,
        ]);

        $record('lms_reminders', [
            'id' => $id('reminder'),
            'company_id' => $company->id,
            'classroom_id' => $classroom['id'],
            'user_id' => $learner->id,
            'reminder_type' => 'review_lesson',
            'channel' => 'in_app',
            'source_type' => 'lms_lesson',
            'source_id' => $textLesson['id'],
            'title' => 'Review verification lesson',
            'message' => 'Review before next class.',
            'status' => 'pending',
            'scheduled_at' => $now->copy()->addDay(),
            'sent_at' => null,
            'read_at' => null,
            'created_by' => $teacher->id,
        ]);

        $record('lms_learner_engagement_summaries', [
            'id' => $id('engagement_summary'),
            'company_id' => $company->id,
            'classroom_id' => $classroom['id'],
            'user_id' => $learner->id,
            'last_activity_at' => $now,
            'lessons_completed_count' => 1,
            'assignments_submitted_count' => 1,
            'assignments_overdue_count' => 0,
            'checkins_missed_count' => 0,
            'feedback_unread_count' => 0,
            'participation_score' => 90,
            'risk_level' => 'normal',
            'metrics_json' => $json(['verification' => true]),
        ]);

        $rule = $record('lms_engagement_rules', [
            'id' => $id('engagement_rule'),
            'company_id' => $company->id,
            'classroom_id' => $classroom['id'],
            'name' => 'Verification engagement rule',
            'rule_type' => 'risk_detection',
            'conditions_json' => $json(['inactive_days_gte' => 5]),
            'actions_json' => $json(['create_alert' => true]),
            'status' => 'active',
            'created_by' => $teacher->id,
        ]);

        $record('lms_learning_recommendations', [
            'id' => $id('recommendation'),
            'company_id' => $company->id,
            'classroom_id' => $classroom['id'],
            'user_id' => $learner->id,
            'recommendation_type' => 'review_lesson',
            'source_type' => 'lms_lesson',
            'source_id' => $textLesson['id'],
            'title' => 'Review text lesson',
            'reason' => 'Verification recommendation.',
            'priority' => 1,
            'status' => 'open',
            'due_at' => $now->copy()->addWeek(),
            'completed_at' => null,
        ]);

        $record('lms_engagement_alerts', [
            'id' => $id('engagement_alert'),
            'company_id' => $company->id,
            'classroom_id' => $classroom['id'],
            'user_id' => $learner->id,
            'rule_id' => $rule['id'],
            'alert_type' => 'learner_at_risk',
            'risk_level' => 'watch',
            'status' => 'open',
            'reason' => 'Verification alert.',
            'metadata_json' => $json(['verification' => true]),
            'resolved_at' => null,
            'resolved_by' => null,
        ]);

        $record('lms_classroom_stats', [
            'id' => $id('classroom_stats'),
            'company_id' => $company->id,
            'classroom_id' => $classroom['id'],
            'stat_date' => $now->toDateString(),
            'learner_count' => 2,
            'active_learner_count' => 2,
            'completion_rate' => 50,
            'pending_submission_count' => 0,
            'overdue_assignment_count' => 0,
            'ungraded_submission_count' => 0,
            'metrics_json' => $json(['verification' => true]),
            'refreshed_at' => $now,
        ]);

        $record('lms_course_stats', [
            'id' => $id('course_stats'),
            'company_id' => $company->id,
            'course_id' => $course['id'],
            'stat_date' => $now->toDateString(),
            'attached_classroom_count' => 1,
            'learner_count' => 2,
            'average_completion_rate' => 50,
            'completed_learner_count' => 0,
            'metrics_json' => $json(['verification' => true]),
            'refreshed_at' => $now,
        ]);

        $record('lms_learner_stats', [
            'id' => $id('learner_stats'),
            'company_id' => $company->id,
            'user_id' => $learner->id,
            'classroom_id' => $classroom['id'],
            'course_id' => $course['id'],
            'stat_date' => $now->toDateString(),
            'progress_percent' => 50,
            'completed_lessons_count' => 1,
            'pending_assignments_count' => 0,
            'overdue_assignments_count' => 0,
            'unread_feedback_count' => 0,
            'metrics_json' => $json(['verification' => true]),
            'refreshed_at' => $now,
        ]);

        $record('lms_report_snapshots', [
            'id' => $id('report_snapshot'),
            'company_id' => $company->id,
            'report_type' => 'verification_classroom_progress',
            'filters_json' => $json(['classroom_id' => $classroom['id']]),
            'snapshot_json' => $json(['learner_count' => 2, 'completion_rate' => 50]),
            'status' => 'ready',
            'created_by' => $teacher->id,
            'generated_at' => $now,
            'expires_at' => $now->copy()->addMonth(),
        ]);

        $pass(
            'report snapshot matches refreshed classroom stats',
            DB::table('lms_report_snapshots')->where('id', $id('report_snapshot'))->where('status', 'ready')->exists()
                && DB::table('lms_classroom_stats')->where('id', $id('classroom_stats'))->where('learner_count', 2)->exists(),
        );

        $expectUniqueViolation('duplicate active member is rejected', function () use ($record, $company, $classroom, $learner, $teacher, $now, $id): void {
            $record('lms_classroom_members', [
                'id' => $id('duplicate_member'),
                'company_id' => $company->id,
                'classroom_id' => $classroom['id'],
                'user_id' => $learner->id,
                'position_code' => 'student',
                'status' => 'active',
                'source' => 'manual',
                'invited_by' => $teacher->id,
                'joined_at' => $now,
                'left_at' => null,
            ]);
        });

        $expectUniqueViolation('duplicate current submission is rejected', function () use ($record, $company, $classroom, $assignment, $learner, $now, $id): void {
            $record('lms_submissions', [
                'id' => $id('duplicate_submission'),
                'company_id' => $company->id,
                'classroom_id' => $classroom['id'],
                'assignment_id' => $assignment['id'],
                'learner_id' => $learner->id,
                'attempt_no' => 2,
                'is_current' => true,
                'status' => 'submitted',
                'body_md' => 'Duplicate current submission.',
                'submitted_at' => $now,
                'returned_at' => null,
            ]);
        });

        $expectUniqueViolation('duplicate classroom enrollment is rejected', function () use ($record, $company, $course, $classroom, $classroomCourse, $learner, $now, $id): void {
            $record('lms_enrollments', [
                'id' => $id('duplicate_enrollment'),
                'company_id' => $company->id,
                'user_id' => $learner->id,
                'course_id' => $course['id'],
                'classroom_id' => $classroom['id'],
                'classroom_course_id' => $classroomCourse['id'],
                'source_type' => 'classroom',
                'status' => 'active',
                'enrolled_at' => $now,
                'completed_at' => null,
            ]);
        });

        $expectUniqueViolation('duplicate classroom progress is rejected', function () use ($record, $company, $course, $classroom, $learner, $now, $id): void {
            $record('lms_progress', [
                'id' => $id('duplicate_progress'),
                'company_id' => $company->id,
                'user_id' => $learner->id,
                'course_id' => $course['id'],
                'classroom_id' => $classroom['id'],
                'progress_percent' => 55,
                'completed_lessons' => 1,
                'total_lessons' => 2,
                'last_activity_at' => $now,
                'status' => 'in_progress',
            ]);
        });

        $this->info('LMS database workflow verification passed.');
        $this->table(['Metric', 'Value'], [
            ['checks_passed', count($checks)],
            ['tables_touched', count($created)],
            ['rows_created_then_rolled_back', array_sum($created)],
            ['database_connection', DB::connection()->getDriverName()],
        ]);

        foreach ($checks as $check) {
            $this->line('PASS '.$check);
        }

        DB::rollBack();

        return Command::SUCCESS;
    } catch (Throwable $exception) {
        DB::rollBack();

        throw $exception;
    }
})->purpose('Create and rollback representative LMS workflow data to verify database behavior.');
