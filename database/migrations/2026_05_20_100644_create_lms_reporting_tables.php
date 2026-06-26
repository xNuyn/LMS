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
        Schema::create('lms_classroom_stats', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('classroom_id')->constrained('lms_classrooms')->cascadeOnDelete();
            $table->date('stat_date')->nullable();
            $table->unsignedInteger('learner_count')->default(0);
            $table->unsignedInteger('active_learner_count')->default(0);
            $table->decimal('completion_rate', 5, 2)->nullable();
            $table->unsignedInteger('pending_submission_count')->default(0);
            $table->unsignedInteger('overdue_assignment_count')->default(0);
            $table->unsignedInteger('ungraded_submission_count')->default(0);
            $table->jsonb('metrics_json')->nullable();
            $table->timestamp('refreshed_at')->nullable();
            $table->timestamps();

            $table->unique(['classroom_id', 'stat_date']);
            $table->index(['company_id', 'stat_date']);
        });

        Schema::create('lms_course_stats', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('course_id')->constrained('lms_courses')->cascadeOnDelete();
            $table->date('stat_date')->nullable();
            $table->unsignedInteger('attached_classroom_count')->default(0);
            $table->unsignedInteger('learner_count')->default(0);
            $table->decimal('average_completion_rate', 5, 2)->nullable();
            $table->unsignedInteger('completed_learner_count')->default(0);
            $table->jsonb('metrics_json')->nullable();
            $table->timestamp('refreshed_at')->nullable();
            $table->timestamps();

            $table->unique(['course_id', 'stat_date']);
            $table->index(['company_id', 'stat_date']);
        });

        Schema::create('lms_learner_stats', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->nullable()->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('classroom_id')->nullable()->constrained('lms_classrooms')->cascadeOnDelete();
            $table->foreignUuid('course_id')->nullable()->constrained('lms_courses')->cascadeOnDelete();
            $table->date('stat_date')->nullable();
            $table->decimal('progress_percent', 5, 2)->nullable();
            $table->unsignedInteger('completed_lessons_count')->default(0);
            $table->unsignedInteger('pending_assignments_count')->default(0);
            $table->unsignedInteger('overdue_assignments_count')->default(0);
            $table->unsignedInteger('unread_feedback_count')->default(0);
            $table->jsonb('metrics_json')->nullable();
            $table->timestamp('refreshed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'classroom_id', 'course_id']);
            $table->index(['company_id', 'stat_date']);
        });

        Schema::create('lms_report_snapshots', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->nullable()->constrained('companies')->restrictOnDelete();
            $table->string('report_type', 100);
            $table->jsonb('filters_json')->nullable();
            $table->jsonb('snapshot_json');
            $table->string('status', 30)->default('ready');
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('generated_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'report_type']);
            $table->index(['status', 'expires_at']);
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE lms_classroom_stats ADD CONSTRAINT lms_classroom_stats_completion_rate_check CHECK (completion_rate IS NULL OR (completion_rate >= 0 AND completion_rate <= 100))');
            DB::statement('ALTER TABLE lms_course_stats ADD CONSTRAINT lms_course_stats_average_completion_rate_check CHECK (average_completion_rate IS NULL OR (average_completion_rate >= 0 AND average_completion_rate <= 100))');
            DB::statement('ALTER TABLE lms_learner_stats ADD CONSTRAINT lms_learner_stats_progress_percent_check CHECK (progress_percent IS NULL OR (progress_percent >= 0 AND progress_percent <= 100))');
            DB::statement("ALTER TABLE lms_report_snapshots ADD CONSTRAINT lms_report_snapshots_status_check CHECK (status IN ('ready', 'failed', 'expired'))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lms_report_snapshots');
        Schema::dropIfExists('lms_learner_stats');
        Schema::dropIfExists('lms_course_stats');
        Schema::dropIfExists('lms_classroom_stats');
    }
};
