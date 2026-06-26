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
        Schema::create('lms_flashcard_decks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->string('title');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->string('language', 20)->nullable();
            $table->string('status', 30)->default('draft');
            $table->string('visibility', 30)->default('private');
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'slug']);
            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'visibility']);
        });

        Schema::create('lms_flashcard_cards', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('deck_id')->constrained('lms_flashcard_decks')->cascadeOnDelete();
            $table->text('front_md');
            $table->text('back_md');
            $table->text('hint_md')->nullable();
            $table->jsonb('media_json')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();

            $table->index(['deck_id', 'display_order']);
            $table->index(['company_id', 'deck_id']);
        });

        Schema::create('lms_flashcard_deck_versions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('deck_id')->constrained('lms_flashcard_decks')->cascadeOnDelete();
            $table->unsignedInteger('version_no');
            $table->jsonb('snapshot_json');
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->unique(['deck_id', 'version_no']);
            $table->index(['company_id', 'deck_id']);
        });

        DB::table('lms_lesson_flashcard_bindings')->delete();

        Schema::table('lms_lesson_flashcard_bindings', function (Blueprint $table) {
            $table->dropColumn('cards_json');
            $table->foreignUuid('flashcard_deck_id')->nullable()->after('lesson_id')->constrained('lms_flashcard_decks')->restrictOnDelete();
            $table->foreignUuid('flashcard_deck_version_id')->nullable()->after('flashcard_deck_id')->constrained('lms_flashcard_deck_versions')->nullOnDelete();
            $table->jsonb('flashcard_snapshot_json')->nullable()->after('flashcard_deck_version_id');
            $table->index(['company_id', 'flashcard_deck_id']);
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE lms_flashcard_decks ADD CONSTRAINT lms_flashcard_decks_status_check CHECK (status IN ('draft', 'published', 'archived'))");
            DB::statement("ALTER TABLE lms_flashcard_decks ADD CONSTRAINT lms_flashcard_decks_visibility_check CHECK (visibility IN ('private', 'company', 'organization', 'public'))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE lms_flashcard_decks DROP CONSTRAINT IF EXISTS lms_flashcard_decks_status_check');
            DB::statement('ALTER TABLE lms_flashcard_decks DROP CONSTRAINT IF EXISTS lms_flashcard_decks_visibility_check');
        }

        Schema::table('lms_lesson_flashcard_bindings', function (Blueprint $table) {
            $table->dropIndex(['company_id', 'flashcard_deck_id']);
            $table->dropConstrainedForeignId('flashcard_deck_version_id');
            $table->dropConstrainedForeignId('flashcard_deck_id');
            $table->dropColumn('flashcard_snapshot_json');
            $table->jsonb('cards_json')->default('[]');
        });

        Schema::dropIfExists('lms_flashcard_deck_versions');
        Schema::dropIfExists('lms_flashcard_cards');
        Schema::dropIfExists('lms_flashcard_decks');
    }
};
