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
        Schema::create('lms_enrollments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->nullable()->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('course_id')->constrained('lms_courses')->restrictOnDelete();
            $table->foreignUuid('classroom_id')->nullable()->constrained('lms_classrooms')->cascadeOnDelete();
            $table->foreignUuid('classroom_course_id')->nullable()->constrained('lms_classroom_courses')->cascadeOnDelete();
            $table->string('source_type', 30)->default('classroom');
            $table->string('status', 30)->default('active');
            $table->timestamp('enrolled_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['classroom_id', 'status']);
            $table->index(['company_id', 'status']);
        });

        DB::statement(
            'CREATE UNIQUE INDEX lms_enrollments_classroom_unique ON lms_enrollments (user_id, course_id, classroom_id) WHERE classroom_id IS NOT NULL'
        );
        DB::statement(
            'CREATE UNIQUE INDEX lms_enrollments_direct_unique ON lms_enrollments (user_id, course_id) WHERE classroom_id IS NULL'
        );

        Schema::create('lms_lesson_attempts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->nullable()->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('course_id')->constrained('lms_courses')->restrictOnDelete();
            $table->foreignUuid('lesson_id')->constrained('lms_lessons')->cascadeOnDelete();
            $table->foreignUuid('classroom_id')->nullable()->constrained('lms_classrooms')->cascadeOnDelete();
            $table->foreignUuid('classroom_course_id')->nullable()->constrained('lms_classroom_courses')->cascadeOnDelete();
            $table->string('status', 30)->default('started');
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->unsignedInteger('time_spent_seconds')->nullable();
            $table->jsonb('metadata_json')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'lesson_id', 'status']);
            $table->index(['classroom_id', 'lesson_id']);
            $table->index(['company_id', 'status']);
        });

        Schema::create('lms_progress', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->nullable()->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('course_id')->constrained('lms_courses')->restrictOnDelete();
            $table->foreignUuid('classroom_id')->nullable()->constrained('lms_classrooms')->cascadeOnDelete();
            $table->decimal('progress_percent', 5, 2)->default(0);
            $table->unsignedInteger('completed_lessons')->default(0);
            $table->unsignedInteger('total_lessons')->default(0);
            $table->timestamp('last_activity_at')->nullable();
            $table->string('status', 30)->default('not_started');
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['classroom_id', 'status']);
            $table->index(['company_id', 'last_activity_at']);
        });

        DB::statement(
            'CREATE UNIQUE INDEX lms_progress_classroom_unique ON lms_progress (user_id, course_id, classroom_id) WHERE classroom_id IS NOT NULL'
        );
        DB::statement(
            'CREATE UNIQUE INDEX lms_progress_direct_unique ON lms_progress (user_id, course_id) WHERE classroom_id IS NULL'
        );

        Schema::create('lms_bookmarks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->nullable()->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('course_id')->constrained('lms_courses')->cascadeOnDelete();
            $table->foreignUuid('lesson_id')->nullable()->constrained('lms_lessons')->cascadeOnDelete();
            $table->foreignUuid('classroom_id')->nullable()->constrained('lms_classrooms')->cascadeOnDelete();
            $table->string('title')->nullable();
            $table->jsonb('metadata_json')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'course_id']);
            $table->index(['lesson_id', 'user_id']);
        });

        Schema::create('lms_notes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->nullable()->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('course_id')->constrained('lms_courses')->cascadeOnDelete();
            $table->foreignUuid('lesson_id')->nullable()->constrained('lms_lessons')->cascadeOnDelete();
            $table->foreignUuid('classroom_id')->nullable()->constrained('lms_classrooms')->cascadeOnDelete();
            $table->longText('body_md');
            $table->jsonb('metadata_json')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'course_id']);
            $table->index(['lesson_id', 'user_id']);
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE lms_enrollments ADD CONSTRAINT lms_enrollments_source_type_check CHECK (source_type IN ('classroom', 'direct'))");
            DB::statement("ALTER TABLE lms_enrollments ADD CONSTRAINT lms_enrollments_status_check CHECK (status IN ('active', 'completed', 'cancelled', 'withdrawn'))");
            DB::statement("ALTER TABLE lms_lesson_attempts ADD CONSTRAINT lms_lesson_attempts_status_check CHECK (status IN ('started', 'completed', 'cancelled'))");
            DB::statement('ALTER TABLE lms_lesson_attempts ADD CONSTRAINT lms_lesson_attempts_time_check CHECK (completed_at IS NULL OR completed_at >= started_at)');
            DB::statement("ALTER TABLE lms_progress ADD CONSTRAINT lms_progress_status_check CHECK (status IN ('not_started', 'in_progress', 'completed'))");
            DB::statement('ALTER TABLE lms_progress ADD CONSTRAINT lms_progress_percent_check CHECK (progress_percent >= 0 AND progress_percent <= 100)');
            DB::statement('ALTER TABLE lms_progress ADD CONSTRAINT lms_progress_lessons_check CHECK (completed_lessons <= total_lessons)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lms_notes');
        Schema::dropIfExists('lms_bookmarks');
        Schema::dropIfExists('lms_progress');
        Schema::dropIfExists('lms_lesson_attempts');
        Schema::dropIfExists('lms_enrollments');
    }
};
