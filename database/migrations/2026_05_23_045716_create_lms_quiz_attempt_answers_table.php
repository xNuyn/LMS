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
        Schema::create('lms_quiz_attempt_answers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->nullable()->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('attempt_id')->constrained('lms_quiz_attempts')->cascadeOnDelete();
            $table->foreignUuid('quiz_id')->constrained('lms_quizzes')->restrictOnDelete();
            $table->foreignUuid('quiz_version_id')->nullable()->constrained('lms_quiz_versions')->nullOnDelete();
            $table->foreignUuid('question_id')->nullable()->constrained('lms_question_bank_questions')->nullOnDelete();
            $table->foreignUuid('question_version_id')->nullable()->constrained('lms_question_versions')->nullOnDelete();
            $table->foreignUuid('section_id')->nullable()->constrained('lms_quiz_sections')->nullOnDelete();
            $table->foreignUuid('item_id')->nullable()->constrained('lms_quiz_question_items')->nullOnDelete();
            $table->unsignedInteger('display_order');
            $table->string('question_type', 50);
            $table->jsonb('prompt_snapshot_json')->nullable();
            $table->jsonb('answer_json')->nullable();
            $table->boolean('is_answered')->default(false);
            $table->boolean('is_correct')->nullable();
            $table->decimal('score', 8, 2)->nullable();
            $table->decimal('max_score', 8, 2)->nullable();
            $table->text('feedback_md')->nullable();
            $table->timestamp('answered_at')->nullable();
            $table->unsignedInteger('save_sequence')->default(0);
            $table->foreignUuid('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('graded_at')->nullable();
            $table->timestamps();

            $table->unique(['attempt_id', 'item_id']);
            $table->index(['attempt_id', 'display_order']);
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE lms_quiz_attempt_answers ADD CONSTRAINT lms_quiz_attempt_answers_score_check CHECK (score IS NULL OR max_score IS NULL OR score <= max_score)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lms_quiz_attempt_answers');
    }
};
