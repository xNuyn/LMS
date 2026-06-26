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
        Schema::table('lms_classroom_members', function (Blueprint $table) {
            $table->string('student_code', 32)->nullable()->after('user_id');
            $table->unique(['classroom_id', 'student_code'], 'lms_classroom_members_classroom_student_code_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lms_classroom_members', function (Blueprint $table) {
            $table->dropUnique('lms_classroom_members_classroom_student_code_unique');
            $table->dropColumn('student_code');
        });
    }
};
