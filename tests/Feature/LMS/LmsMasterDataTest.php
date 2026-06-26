<?php

use Database\Seeders\LmsMasterDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;

test('lms master seed contains only mandatory foundation data', function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(LmsMasterDataSeeder::class);

    expect(DB::table('companies')->where('slug', 'opendev')->count())->toBe(1)
        ->and(DB::table('roles')->count())->toBe(5)
        ->and(DB::table('permissions')->where('name', 'like', 'lms.%')->count())->toBe(17)
        ->and(DB::table('lms_question_subjects')->where('code', 'JPN')->count())->toBe(1)
        ->and(DB::table('lms_question_levels')->whereIn('code', ['JLPT_N5', 'JLPT_N4', 'JLPT_N3', 'JLPT_N2', 'JLPT_N1'])->count())->toBe(5)
        ->and(DB::table('lms_question_topics')->whereIn('code', [
            'JPN_GREETING',
            'JPN_HIRAGANA',
            'JPN_KATAKANA',
            'JPN_KANJI',
            'JPN_VOCABULARY',
            'JPN_GRAMMAR',
            'JPN_READING',
            'JPN_LISTENING',
            'JPN_SPEAKING',
            'JPN_WRITING',
            'JPN_CONVERSATION',
        ])->count())->toBe(11)
        ->and(DB::table('users')->count())->toBe(0)
        ->and(DB::table('lms_courses')->count())->toBe(0)
        ->and(DB::table('lms_question_bank_questions')->count())->toBe(0)
        ->and(DB::table('lms_quizzes')->count())->toBe(0)
        ->and(DB::table('lms_classrooms')->count())->toBe(0);
});

test('lms master seed is idempotent', function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(LmsMasterDataSeeder::class);
    $this->seed(LmsMasterDataSeeder::class);

    expect(DB::table('lms_question_subjects')->where('code', 'JPN')->count())->toBe(1)
        ->and(DB::table('lms_question_levels')->count())->toBe(5)
        ->and(DB::table('lms_question_topics')->count())->toBe(11);
});
