<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('lms_engagement_events', function (Blueprint $table) {
            $table->unique(['user_id', 'event_type', 'source_type', 'source_id'], 'lms_engagement_events_student_source_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lms_engagement_events', function (Blueprint $table) {
            $table->dropUnique('lms_engagement_events_student_source_unique');
        });
    }
};
