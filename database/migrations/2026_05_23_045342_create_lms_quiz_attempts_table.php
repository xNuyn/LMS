<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('lms_quiz_attempts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->nullable()->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('classroom_id')->nullable()->constrained('lms_classrooms')->nullOnDelete();
            $table->foreignUuid('classroom_course_id')->nullable()->constrained('lms_classroom_courses')->nullOnDelete();
            $table->foreignUuid('course_id')->nullable()->constrained('lms_courses')->nullOnDelete();
            $table->foreignUuid('lesson_id')->nullable()->constrained('lms_lessons')->nullOnDelete();
            $table->foreignUuid('assignment_id')->nullable()->constrained('lms_classroom_assignments')->nullOnDelete();
            $table->foreignUuid('quiz_id')->constrained('lms_quizzes')->restrictOnDelete();
            $table->foreignUuid('quiz_version_id')->nullable()->constrained('lms_quiz_versions')->nullOnDelete();
            $table->foreignUuid('learner_id')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('attempt_no');
            $table->string('source_type', 30);
            $table->string('status', 30)->default('in_progress');
            $table->timestamp('started_at');
            $table->timestamp('last_saved_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('graded_at')->nullable();
            $table->timestamp('score_released_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->unsignedInteger('time_spent_seconds')->nullable();
            $table->decimal('score', 8, 2)->nullable();
            $table->decimal('max_score', 8, 2)->nullable();
            $table->boolean('passed')->nullable();
            $table->jsonb('quiz_snapshot_json');
            $table->jsonb('settings_snapshot_json')->nullable();
            $table->jsonb('question_order_json')->nullable();
            $table->jsonb('metadata_json')->nullable();
            $table->timestamps();

            $table->index(['learner_id', 'status', 'started_at']);
            $table->index(['classroom_id', 'quiz_id', 'status']);
            $table->index(['assignment_id', 'learner_id', 'status']);
            $table->index(['lesson_id', 'learner_id', 'status']);
        });

        DB::statement(
            'CREATE UNIQUE INDEX lms_quiz_attempts_classroom_attempt_unique ON lms_quiz_attempts (quiz_id, learner_id, classroom_id, source_type, attempt_no) WHERE classroom_id IS NOT NULL'
        );
        DB::statement(
            'CREATE UNIQUE INDEX lms_quiz_attempts_direct_attempt_unique ON lms_quiz_attempts (quiz_id, learner_id, source_type, attempt_no) WHERE classroom_id IS NULL'
        );

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE lms_quiz_attempts ADD CONSTRAINT lms_quiz_attempts_source_type_check CHECK (source_type IN ('lesson', 'assignment', 'manual_preview'))");
            DB::statement("ALTER TABLE lms_quiz_attempts ADD CONSTRAINT lms_quiz_attempts_status_check CHECK (status IN ('in_progress', 'submitted', 'graded', 'expired', 'cancelled'))");
            DB::statement('ALTER TABLE lms_quiz_attempts ADD CONSTRAINT lms_quiz_attempts_submitted_time_check CHECK (submitted_at IS NULL OR submitted_at >= started_at)');
            DB::statement('ALTER TABLE lms_quiz_attempts ADD CONSTRAINT lms_quiz_attempts_score_check CHECK (score IS NULL OR max_score IS NULL OR score <= max_score)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lms_quiz_attempts');
    }
};
