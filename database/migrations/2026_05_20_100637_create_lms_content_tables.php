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
        Schema::create('lms_courses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->string('title');
            $table->string('slug');
            $table->string('subtitle')->nullable();
            $table->text('description')->nullable();
            $table->foreignUuid('cover_media_id')->nullable()->constrained('lms_media_assets')->nullOnDelete();
            $table->string('language', 20)->nullable();
            $table->string('difficulty', 50)->nullable();
            $table->unsignedInteger('estimated_duration_minutes')->nullable();
            $table->string('status', 30)->default('draft');
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'slug']);
            $table->index(['company_id', 'status']);
        });

        Schema::create('lms_course_modules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('course_id')->constrained('lms_courses')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->string('status', 30)->default('draft');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'course_id']);
            $table->index(['course_id', 'display_order']);
            $table->index(['company_id', 'status']);
        });

        Schema::create('lms_lessons', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('course_id')->constrained('lms_courses')->cascadeOnDelete();
            $table->foreignUuid('module_id')->constrained('lms_course_modules')->cascadeOnDelete();
            $table->string('title');
            $table->string('slug');
            $table->string('lesson_type', 30);
            $table->unsignedInteger('display_order')->default(0);
            $table->unsignedInteger('estimated_duration_minutes')->nullable();
            $table->boolean('is_free_preview')->default(false);
            $table->string('status', 30)->default('draft');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['course_id', 'slug']);
            $table->index(['course_id', 'module_id', 'display_order']);
            $table->index(['company_id', 'status']);
            $table->index('lesson_type');
        });

        Schema::create('lms_course_revisions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('course_id')->constrained('lms_courses')->cascadeOnDelete();
            $table->unsignedInteger('revision_no');
            $table->string('title');
            $table->jsonb('snapshot_json');
            $table->foreignUuid('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at');
            $table->string('status', 30)->default('active');
            $table->timestamps();

            $table->unique(['course_id', 'revision_no']);
            $table->index(['company_id', 'status']);
        });

        Schema::create('lms_lesson_texts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('lesson_id')->unique()->constrained('lms_lessons')->cascadeOnDelete();
            $table->longText('body_md');
            $table->timestamps();
        });

        Schema::create('lms_lesson_embeds', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('lesson_id')->unique()->constrained('lms_lessons')->cascadeOnDelete();
            $table->string('embed_type', 50);
            $table->text('embed_url');
            $table->string('title')->nullable();
            $table->jsonb('metadata_json')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'embed_type']);
        });

        Schema::create('lms_lesson_flashcard_bindings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('lesson_id')->unique()->constrained('lms_lessons')->cascadeOnDelete();
            $table->jsonb('cards_json');
            $table->timestamps();
        });

        Schema::create('lms_lesson_slideshow_bindings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('lesson_id')->unique()->constrained('lms_lessons')->cascadeOnDelete();
            $table->jsonb('slides_json');
            $table->timestamps();
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE lms_courses ADD CONSTRAINT lms_courses_status_check CHECK (status IN ('draft', 'published', 'archived'))");
            DB::statement("ALTER TABLE lms_course_modules ADD CONSTRAINT lms_course_modules_status_check CHECK (status IN ('draft', 'published', 'archived'))");
            DB::statement("ALTER TABLE lms_lessons ADD CONSTRAINT lms_lessons_type_check CHECK (lesson_type IN ('text', 'embed', 'flashcard', 'slideshow', 'quiz'))");
            DB::statement("ALTER TABLE lms_lessons ADD CONSTRAINT lms_lessons_status_check CHECK (status IN ('draft', 'published', 'archived'))");
            DB::statement("ALTER TABLE lms_course_revisions ADD CONSTRAINT lms_course_revisions_status_check CHECK (status IN ('active', 'superseded', 'archived'))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lms_lesson_slideshow_bindings');
        Schema::dropIfExists('lms_lesson_flashcard_bindings');
        Schema::dropIfExists('lms_lesson_embeds');
        Schema::dropIfExists('lms_lesson_texts');
        Schema::dropIfExists('lms_course_revisions');
        Schema::dropIfExists('lms_lessons');
        Schema::dropIfExists('lms_course_modules');
        Schema::dropIfExists('lms_courses');
    }
};
