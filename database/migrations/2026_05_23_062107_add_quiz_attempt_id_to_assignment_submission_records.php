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
        DB::statement('DROP INDEX IF EXISTS lms_submissions_current_unique');

        Schema::table('lms_submissions', function (Blueprint $table) {
            $table->foreignUuid('quiz_attempt_id')->nullable()->after('assignment_id')->constrained('lms_quiz_attempts')->nullOnDelete();
            $table->index('quiz_attempt_id');
        });

        DB::statement(
            "CREATE UNIQUE INDEX lms_submissions_current_unique ON lms_submissions (assignment_id, learner_id) WHERE is_current = true AND status <> 'cancelled'"
        );

        Schema::table('lms_assignment_grades', function (Blueprint $table) {
            $table->foreignUuid('quiz_attempt_id')->nullable()->after('submission_id')->constrained('lms_quiz_attempts')->nullOnDelete();
            $table->index('quiz_attempt_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lms_assignment_grades', function (Blueprint $table) {
            $table->dropConstrainedForeignId('quiz_attempt_id');
        });

        DB::statement('DROP INDEX IF EXISTS lms_submissions_current_unique');

        Schema::table('lms_submissions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('quiz_attempt_id');
        });

        DB::statement(
            "CREATE UNIQUE INDEX lms_submissions_current_unique ON lms_submissions (assignment_id, learner_id) WHERE is_current = true AND status <> 'cancelled'"
        );
    }
};
