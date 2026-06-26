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
        Schema::create('lms_content_series', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('subject_id')->nullable()->constrained('lms_question_subjects')->nullOnDelete();
            $table->foreignUuid('level_id')->nullable()->constrained('lms_question_levels')->nullOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->string('series_type', 50)->default('legacy_series');
            $table->string('skill', 50)->nullable();
            $table->string('source', 50)->default('manual');
            $table->string('source_key')->nullable();
            $table->text('description')->nullable();
            $table->jsonb('metadata_json')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'slug']);
            $table->unique(['company_id', 'source', 'source_key']);
            $table->index(['company_id', 'series_type']);
            $table->index(['company_id', 'level_id', 'skill']);
        });

        Schema::create('lms_content_series_quizzes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('series_id')->constrained('lms_content_series')->cascadeOnDelete();
            $table->foreignUuid('quiz_id')->constrained('lms_quizzes')->cascadeOnDelete();
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_primary')->default(true);
            $table->unsignedInteger('question_count')->nullable();
            $table->jsonb('metadata_json')->nullable();
            $table->timestamps();

            $table->unique(['series_id', 'quiz_id']);
            $table->index(['company_id', 'series_id', 'display_order']);
            $table->index(['quiz_id', 'is_primary']);
        });

        Schema::create('lms_content_series_lessons', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('series_id')->constrained('lms_content_series')->cascadeOnDelete();
            $table->foreignUuid('lesson_id')->constrained('lms_lessons')->cascadeOnDelete();
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_primary')->default(true);
            $table->unsignedInteger('card_count')->nullable();
            $table->jsonb('metadata_json')->nullable();
            $table->timestamps();

            $table->unique(['series_id', 'lesson_id']);
            $table->index(['company_id', 'series_id', 'display_order']);
            $table->index(['lesson_id', 'is_primary']);
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE lms_content_series ADD CONSTRAINT lms_content_series_type_check CHECK (series_type IN ('book', 'exam_pack', 'legacy_series', 'topic_pack', 'custom'))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lms_content_series_lessons');
        Schema::dropIfExists('lms_content_series_quizzes');
        Schema::dropIfExists('lms_content_series');
    }
};
