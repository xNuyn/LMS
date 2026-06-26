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
        Schema::create('lms_classroom_assignments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('classroom_id')->constrained('lms_classrooms')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('source_type', 50);
            $table->uuid('source_id')->nullable();
            $table->uuid('source_version_id')->nullable();
            $table->jsonb('source_snapshot_json')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->decimal('max_score', 8, 2)->nullable();
            $table->decimal('pass_score', 8, 2)->nullable();
            $table->string('status', 30)->default('draft');
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['classroom_id', 'status', 'due_at']);
            $table->index(['company_id', 'status']);
            $table->index(['source_type', 'source_id']);
        });

        Schema::create('lms_submissions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('classroom_id')->constrained('lms_classrooms')->cascadeOnDelete();
            $table->foreignUuid('assignment_id')->constrained('lms_classroom_assignments')->cascadeOnDelete();
            $table->foreignUuid('learner_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('attempt_no')->default(1);
            $table->boolean('is_current')->default(true);
            $table->string('status', 30)->default('draft');
            $table->longText('body_md')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->timestamps();

            $table->unique(['assignment_id', 'learner_id', 'attempt_no']);
            $table->index(['assignment_id', 'learner_id', 'is_current', 'status']);
            $table->index(['classroom_id', 'status']);
            $table->index(['learner_id', 'status']);
        });

        DB::statement(
            "CREATE UNIQUE INDEX lms_submissions_current_unique ON lms_submissions (assignment_id, learner_id) WHERE is_current = true AND status <> 'cancelled'"
        );

        Schema::create('lms_submission_files', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('submission_id')->constrained('lms_submissions')->cascadeOnDelete();
            $table->foreignUuid('media_asset_id')->constrained('lms_media_assets')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['submission_id', 'media_asset_id']);
            $table->index(['company_id', 'media_asset_id']);
        });

        Schema::create('lms_assignment_grades', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('classroom_id')->constrained('lms_classrooms')->cascadeOnDelete();
            $table->foreignUuid('assignment_id')->constrained('lms_classroom_assignments')->cascadeOnDelete();
            $table->foreignUuid('learner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('submission_id')->nullable()->constrained('lms_submissions')->nullOnDelete();
            $table->decimal('score', 8, 2)->nullable();
            $table->decimal('max_score', 8, 2)->nullable();
            $table->boolean('passed')->nullable();
            $table->string('status', 30)->default('pending');
            $table->longText('feedback_md')->nullable();
            $table->foreignUuid('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('graded_at')->nullable();
            $table->foreignUuid('returned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('returned_at')->nullable();
            $table->timestamps();

            $table->unique(['assignment_id', 'learner_id']);
            $table->index(['classroom_id', 'status']);
            $table->index(['learner_id', 'status']);
        });

        Schema::create('lms_rubrics', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('assignment_id')->nullable()->constrained('lms_classroom_assignments')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('max_score', 8, 2)->nullable();
            $table->string('status', 30)->default('draft');
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'status']);
            $table->index('assignment_id');
        });

        Schema::create('lms_rubric_criteria', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('rubric_id')->constrained('lms_rubrics')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('max_score', 8, 2);
            $table->unsignedInteger('display_order')->default(0);
            $table->jsonb('levels_json')->nullable();
            $table->timestamps();

            $table->index(['rubric_id', 'display_order']);
        });

        Schema::create('lms_submission_reviews', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('submission_id')->constrained('lms_submissions')->cascadeOnDelete();
            $table->foreignUuid('grade_id')->nullable()->constrained('lms_assignment_grades')->nullOnDelete();
            $table->foreignUuid('rubric_id')->nullable()->constrained('lms_rubrics')->nullOnDelete();
            $table->jsonb('criterion_scores_json')->nullable();
            $table->decimal('total_score', 8, 2)->nullable();
            $table->longText('review_md')->nullable();
            $table->foreignUuid('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['submission_id', 'rubric_id']);
            $table->index(['grade_id', 'reviewed_at']);
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE lms_classroom_assignments ADD CONSTRAINT lms_classroom_assignments_source_type_check CHECK (source_type IN ('manual', 'quiz'))");
            DB::statement("ALTER TABLE lms_classroom_assignments ADD CONSTRAINT lms_classroom_assignments_status_check CHECK (status IN ('draft', 'published', 'closed', 'archived'))");
            DB::statement('ALTER TABLE lms_classroom_assignments ADD CONSTRAINT lms_classroom_assignments_score_check CHECK ((max_score IS NULL OR max_score >= 0) AND (pass_score IS NULL OR pass_score >= 0) AND (max_score IS NULL OR pass_score IS NULL OR pass_score <= max_score))');
            DB::statement("ALTER TABLE lms_submissions ADD CONSTRAINT lms_submissions_status_check CHECK (status IN ('draft', 'submitted', 'late', 'returned', 'resubmitted', 'cancelled'))");
            DB::statement("ALTER TABLE lms_assignment_grades ADD CONSTRAINT lms_assignment_grades_status_check CHECK (status IN ('pending', 'graded', 'returned', 'needs_revision'))");
            DB::statement('ALTER TABLE lms_assignment_grades ADD CONSTRAINT lms_assignment_grades_score_check CHECK ((score IS NULL OR score >= 0) AND (max_score IS NULL OR max_score >= 0) AND (score IS NULL OR max_score IS NULL OR score <= max_score))');
            DB::statement("ALTER TABLE lms_rubrics ADD CONSTRAINT lms_rubrics_status_check CHECK (status IN ('draft', 'active', 'archived'))");
            DB::statement('ALTER TABLE lms_rubric_criteria ADD CONSTRAINT lms_rubric_criteria_max_score_check CHECK (max_score >= 0)');
            DB::statement('ALTER TABLE lms_submission_reviews ADD CONSTRAINT lms_submission_reviews_total_score_check CHECK (total_score IS NULL OR total_score >= 0)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lms_submission_reviews');
        Schema::dropIfExists('lms_rubric_criteria');
        Schema::dropIfExists('lms_rubrics');
        Schema::dropIfExists('lms_assignment_grades');
        Schema::dropIfExists('lms_submission_files');
        Schema::dropIfExists('lms_submissions');
        Schema::dropIfExists('lms_classroom_assignments');
    }
};
