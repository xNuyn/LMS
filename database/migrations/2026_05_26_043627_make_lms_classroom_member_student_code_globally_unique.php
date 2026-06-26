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
        DB::statement(<<<'SQL'
            update lms_classroom_members
            set student_code = null
            where id in (
                select id
                from (
                    select
                        id,
                        row_number() over (partition by student_code order by classroom_id, id) as duplicate_number
                    from lms_classroom_members
                    where student_code is not null
                ) duplicate_student_codes
                where duplicate_number > 1
            )
        SQL);

        Schema::table('lms_classroom_members', function (Blueprint $table) {
            $table->dropUnique('lms_classroom_members_classroom_student_code_unique');
            $table->unique('student_code', 'lms_classroom_members_student_code_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lms_classroom_members', function (Blueprint $table) {
            $table->dropUnique('lms_classroom_members_student_code_unique');
            $table->unique(['classroom_id', 'student_code'], 'lms_classroom_members_classroom_student_code_unique');
        });
    }
};
