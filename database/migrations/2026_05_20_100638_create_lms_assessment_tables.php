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
        Schema::create('lms_question_subjects', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->string('name');
            $table->string('code', 100);
            $table->text('description')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();

            $table->unique(['company_id', 'code']);
            $table->index(['company_id', 'display_order']);
        });

        Schema::create('lms_question_levels', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->string('name');
            $table->string('code', 100);
            $table->text('description')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();

            $table->unique(['company_id', 'code']);
            $table->index(['company_id', 'display_order']);
        });

        Schema::create('lms_question_topics', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('subject_id')->nullable()->constrained('lms_question_subjects')->nullOnDelete();
            $table->string('name');
            $table->string('code', 100);
            $table->text('description')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();

            $table->unique(['company_id', 'code']);
            $table->index(['company_id', 'subject_id', 'display_order']);
        });

        Schema::create('lms_question_bank_questions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('subject_id')->nullable()->constrained('lms_question_subjects')->nullOnDelete();
            $table->foreignUuid('level_id')->nullable()->constrained('lms_question_levels')->nullOnDelete();
            $table->foreignUuid('topic_id')->nullable()->constrained('lms_question_topics')->nullOnDelete();
            $table->uuid('parent_question_id')->nullable();
            $table->string('question_type', 50);
            $table->longText('prompt_md');
            $table->jsonb('stimulus_json')->nullable();
            $table->jsonb('choices_json')->nullable();
            $table->jsonb('correct_answer_json')->nullable();
            $table->jsonb('answer_schema_json')->nullable();
            $table->longText('explanation_md')->nullable();
            $table->decimal('points', 8, 2)->default(1);
            $table->string('difficulty', 50)->nullable();
            $table->string('grading_method', 30)->default('auto');
            $table->jsonb('metadata_json')->nullable();
            $table->string('status', 30)->default('draft');
            $table->string('visibility', 30)->default('private');
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'question_type']);
            $table->index(['company_id', 'visibility']);
            $table->index(['subject_id', 'level_id', 'topic_id']);
            $table->index('parent_question_id');
        });

        Schema::create('lms_question_versions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('question_id')->constrained('lms_question_bank_questions')->cascadeOnDelete();
            $table->unsignedInteger('version_no');
            $table->jsonb('snapshot_json');
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->unique(['question_id', 'version_no']);
            $table->index(['company_id', 'question_id']);
        });

        Schema::create('lms_quizzes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('quiz_type', 50)->default('checkpoint');
            $table->string('status', 30)->default('draft');
            $table->string('visibility', 30)->default('private');
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'quiz_type']);
            $table->index(['company_id', 'visibility']);
        });

        Schema::create('lms_quiz_versions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('quiz_id')->constrained('lms_quizzes')->cascadeOnDelete();
            $table->unsignedInteger('version_no');
            $table->jsonb('snapshot_json');
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->unique(['quiz_id', 'version_no']);
            $table->index(['company_id', 'quiz_id']);
        });

        Schema::create('lms_quiz_sections', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('quiz_id')->constrained('lms_quizzes')->cascadeOnDelete();
            $table->string('title');
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();

            $table->index(['quiz_id', 'display_order']);
        });

        Schema::create('lms_quiz_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('quiz_id')->unique()->constrained('lms_quizzes')->cascadeOnDelete();
            $table->unsignedInteger('time_limit_minutes')->nullable();
            $table->unsignedInteger('attempt_limit')->nullable();
            $table->timestamp('available_from')->nullable();
            $table->timestamp('available_until')->nullable();
            $table->boolean('shuffle_questions')->default(false);
            $table->boolean('shuffle_choices')->default(false);
            $table->boolean('randomize_sections')->default(false);
            $table->decimal('pass_score', 8, 2)->nullable();
            $table->string('grading_mode', 30)->default('auto');
            $table->string('question_selection_mode', 30)->default('fixed');
            $table->unsignedInteger('question_count')->nullable();
            $table->string('show_result_policy', 50)->default('after_submit');
            $table->jsonb('review_policy_json')->nullable();
            $table->timestamps();
        });

        Schema::create('lms_quiz_question_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('quiz_id')->constrained('lms_quizzes')->cascadeOnDelete();
            $table->foreignUuid('section_id')->nullable()->constrained('lms_quiz_sections')->nullOnDelete();
            $table->string('item_type', 30)->default('fixed_question');
            $table->foreignUuid('question_id')->nullable()->constrained('lms_question_bank_questions')->restrictOnDelete();
            $table->foreignUuid('question_version_id')->nullable()->constrained('lms_question_versions')->nullOnDelete();
            $table->jsonb('pool_filter_json')->nullable();
            $table->unsignedInteger('draw_count')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->decimal('points', 8, 2)->nullable();
            $table->boolean('is_required')->default(true);
            $table->jsonb('settings_json')->nullable();
            $table->timestamps();

            $table->index(['quiz_id', 'section_id', 'display_order']);
            $table->index(['quiz_id', 'item_type']);
            $table->index(['question_id', 'question_version_id']);
        });

        Schema::create('lms_lesson_quiz_bindings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('lesson_id')->unique()->constrained('lms_lessons')->cascadeOnDelete();
            $table->foreignUuid('quiz_id')->constrained('lms_quizzes')->restrictOnDelete();
            $table->foreignUuid('quiz_version_id')->nullable()->constrained('lms_quiz_versions')->nullOnDelete();
            $table->jsonb('quiz_snapshot_json')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'quiz_id']);
        });

        Schema::table('lms_question_bank_questions', function (Blueprint $table) {
            $table->foreign('parent_question_id')->references('id')->on('lms_question_bank_questions')->nullOnDelete();
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE lms_question_bank_questions ADD CONSTRAINT lms_question_bank_questions_type_check CHECK (question_type IN ('single_choice', 'multiple_choice', 'true_false', 'short_answer', 'essay', 'fill_blank', 'matching', 'ordering', 'numeric', 'listening', 'audio_response', 'file_upload'))");
            DB::statement("ALTER TABLE lms_question_bank_questions ADD CONSTRAINT lms_question_bank_questions_grading_method_check CHECK (grading_method IN ('auto', 'manual', 'mixed'))");
            DB::statement("ALTER TABLE lms_question_bank_questions ADD CONSTRAINT lms_question_bank_questions_status_check CHECK (status IN ('draft', 'published', 'archived'))");
            DB::statement("ALTER TABLE lms_question_bank_questions ADD CONSTRAINT lms_question_bank_questions_visibility_check CHECK (visibility IN ('private', 'company', 'organization', 'public'))");
            DB::statement('ALTER TABLE lms_question_bank_questions ADD CONSTRAINT lms_question_bank_questions_points_check CHECK (points >= 0)');
            DB::statement("ALTER TABLE lms_quizzes ADD CONSTRAINT lms_quizzes_type_check CHECK (quiz_type IN ('practice', 'graded_quiz', 'exam', 'placement_test', 'checkpoint', 'survey', 'homework'))");
            DB::statement("ALTER TABLE lms_quizzes ADD CONSTRAINT lms_quizzes_status_check CHECK (status IN ('draft', 'published', 'archived'))");
            DB::statement("ALTER TABLE lms_quizzes ADD CONSTRAINT lms_quizzes_visibility_check CHECK (visibility IN ('private', 'company', 'organization', 'public'))");
            DB::statement("ALTER TABLE lms_quiz_settings ADD CONSTRAINT lms_quiz_settings_grading_mode_check CHECK (grading_mode IN ('auto', 'manual', 'mixed'))");
            DB::statement("ALTER TABLE lms_quiz_settings ADD CONSTRAINT lms_quiz_settings_selection_mode_check CHECK (question_selection_mode IN ('fixed', 'random_pool', 'hybrid'))");
            DB::statement("ALTER TABLE lms_quiz_settings ADD CONSTRAINT lms_quiz_settings_result_policy_check CHECK (show_result_policy IN ('after_submit', 'after_close', 'manual_release', 'never'))");
            DB::statement('ALTER TABLE lms_quiz_settings ADD CONSTRAINT lms_quiz_settings_time_limit_check CHECK (time_limit_minutes IS NULL OR time_limit_minutes >= 1)');
            DB::statement('ALTER TABLE lms_quiz_settings ADD CONSTRAINT lms_quiz_settings_attempt_limit_check CHECK (attempt_limit IS NULL OR attempt_limit >= 1)');
            DB::statement('ALTER TABLE lms_quiz_settings ADD CONSTRAINT lms_quiz_settings_pass_score_check CHECK (pass_score IS NULL OR pass_score >= 0)');
            DB::statement('ALTER TABLE lms_quiz_settings ADD CONSTRAINT lms_quiz_settings_available_window_check CHECK (available_from IS NULL OR available_until IS NULL OR available_from <= available_until)');
            DB::statement('ALTER TABLE lms_quiz_settings ADD CONSTRAINT lms_quiz_settings_question_count_check CHECK (question_count IS NULL OR question_count >= 1)');
            DB::statement("ALTER TABLE lms_quiz_question_items ADD CONSTRAINT lms_quiz_question_items_type_check CHECK (item_type IN ('fixed_question', 'question_pool'))");
            DB::statement('ALTER TABLE lms_quiz_question_items ADD CONSTRAINT lms_quiz_question_items_points_check CHECK (points IS NULL OR points >= 0)');
            DB::statement('ALTER TABLE lms_quiz_question_items ADD CONSTRAINT lms_quiz_question_items_draw_count_check CHECK (draw_count IS NULL OR draw_count >= 1)');
            DB::statement("ALTER TABLE lms_quiz_question_items ADD CONSTRAINT lms_quiz_question_items_source_check CHECK ((item_type = 'fixed_question' AND question_id IS NOT NULL AND pool_filter_json IS NULL AND draw_count IS NULL) OR (item_type = 'question_pool' AND question_id IS NULL AND question_version_id IS NULL AND pool_filter_json IS NOT NULL AND draw_count IS NOT NULL))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lms_lesson_quiz_bindings');
        Schema::dropIfExists('lms_quiz_question_items');
        Schema::dropIfExists('lms_quiz_settings');
        Schema::dropIfExists('lms_quiz_sections');
        Schema::dropIfExists('lms_quiz_versions');
        Schema::dropIfExists('lms_quizzes');
        Schema::dropIfExists('lms_question_versions');
        Schema::dropIfExists('lms_question_bank_questions');
        Schema::dropIfExists('lms_question_topics');
        Schema::dropIfExists('lms_question_levels');
        Schema::dropIfExists('lms_question_subjects');
    }
};
