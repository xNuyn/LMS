<?php

namespace Database\Seeders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\Core\Enums\Role;
use Modules\Core\Enums\UserStatus;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\Core\Support\DefaultCompany;
use Modules\Core\Support\Uuid\Uuid7;
use Spatie\Permission\Models\Permission as SpatiePermission;
use Spatie\Permission\Models\Role as SpatieRole;

class LmsAdvancedJapaneseClassSeeder extends Seeder
{
    private const DEMO_PASSWORD = 'Pass@123';

    private const SEED_NAMESPACE = 'lms-advanced-japanese-class-demo';

    private const STUDENT_COUNT = 120;

    private const MODULE_COUNT = 5;

    private const LESSONS_PER_MODULE = 12;

    private const FLASHCARD_COUNT = 30;

    private const QUIZ_QUESTION_COUNT = 20;

    private const MASTER_TAXONOMY_KEYS = [
        'subject_japanese',
        'level_n2',
        'level_n1',
        'topic_kanji',
        'topic_vocabulary',
        'topic_grammar',
        'topic_reading',
        'topic_listening',
        'topic_speaking',
        'topic_writing',
        'topic_conversation',
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->ensureRolesExist();
            $this->call(LmsMasterDataSeeder::class);

            $company = app(DefaultCompany::class)->resolve();
            $users = $this->seedUsers($company);

            $this->seedContent($company, $users);
            $this->seedAssessments($company, $users);
            $this->seedClassroom($company, $users);
            $this->seedLearnerRuntime($company, $users);
            $this->seedReporting($company, $users);
        }, 3);
    }

    private function ensureRolesExist(): void
    {
        if (
            SpatieRole::query()->where('name', Role::Guest->value)->where('guard_name', 'web')->exists()
            && SpatiePermission::query()->where('name', 'lms.dashboard.view')->where('guard_name', 'web')->exists()
        ) {
            return;
        }

        $this->call(RolePermissionSeeder::class);
    }

    /**
     * @return array{teacher: User, assistant: User, admin: User|null, students: list<User>}
     */
    private function seedUsers(Company $company): array
    {
        $teacher = $this->seedUser(
            $company,
            'advanced.sensei@example.com',
            'Akiko Advanced Sensei',
            Role::Staff,
            -20,
        );
        $assistant = $this->seedUser(
            $company,
            'advanced.tutor@example.com',
            'Riku Advanced Tutor',
            Role::Staff,
            -18,
        );
        $admin = User::query()->where('email', 'admin@example.com')->first();

        $students = [];

        for ($number = 1; $number <= self::STUDENT_COUNT; $number++) {
            $studentNumber = $this->studentNumber($number);
            $students[] = $this->seedUser(
                $company,
                "advanced.japanese.student{$studentNumber}@example.com",
                "Advanced Japanese Student {$studentNumber}",
                Role::Guest,
                -($number % 28),
            );
        }

        return [
            'teacher' => $teacher,
            'assistant' => $assistant,
            'admin' => $admin,
            'students' => $students,
        ];
    }

    private function seedUser(Company $company, string $email, string $name, Role $role, int $lastLoginDays): User
    {
        $user = User::withTrashed()->updateOrCreate(
            ['email' => $email],
            [
                'company_id' => $company->id,
                'name' => $name,
                'password' => self::DEMO_PASSWORD,
                'email_verified_at' => $this->at(-30),
                'status' => UserStatus::Active,
                'privacy_level' => 1,
                'preferred_locale' => 'vi',
                'preferred_answer_language' => 'ja',
                'timezone' => 'Asia/Ho_Chi_Minh',
                'last_login_at' => $this->at($lastLoginDays),
            ],
        );

        if ($user->trashed()) {
            $user->restore();
        }

        $user->syncRoles([$role->value]);

        return $user;
    }

    /**
     * @param  array{teacher: User, assistant: User, admin: User|null, students: list<User>}  $users
     */
    private function seedContent(Company $company, array $users): void
    {
        $this->upsert('lms_media_assets', [[
            'id' => $this->id('cover_advanced_japanese'),
            'company_id' => $company->id,
            'disk' => 'public',
            'path' => 'lms/demo/advanced-japanese-cover.jpg',
            'original_name' => 'advanced-japanese-cover.jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => 356352,
            'checksum' => 'demo-cover-advanced-japanese',
            'asset_type' => 'image',
            'title' => 'Advanced Japanese cover',
            'metadata_json' => $this->json(['width' => 1280, 'height' => 720, 'alt' => 'Advanced Japanese classroom']),
            'uploaded_by' => $users['teacher']->id,
        ]]);

        $courseRows = [];
        $mediaAttachmentRows = [];
        $moduleRows = [];
        $lessonRows = [];
        $textRows = [];
        $flashcardRows = [];
        $flashcardDeckRows = [];
        $flashcardCardRows = [];
        $flashcardVersionRows = [];
        $revisionRows = [];

        foreach ($this->advancedModules() as $moduleOrder => $module) {
            $moduleNumber = $moduleOrder + 1;
            $courseKey = $this->courseKey($module['key']);
            $courseId = $this->id($courseKey);

            $courseRows[] = [
                'id' => $courseId,
                'company_id' => $company->id,
                'title' => $module['title'],
                'slug' => $this->courseSlug($module['key']),
                'subtitle' => $module['description'],
                'description' => "Chương trình tiếng Nhật nâng cao tập trung vào {$module['focus']} với 12 bài học, 2 bộ flashcard và 2 quiz 20 câu.",
                'cover_media_id' => $this->id('cover_advanced_japanese'),
                'language' => 'ja',
                'difficulty' => 'advanced',
                'estimated_duration_minutes' => self::LESSONS_PER_MODULE * 45,
                'status' => 'published',
                'created_by' => $users['teacher']->id,
                'updated_by' => $users['assistant']->id,
                'published_at' => $this->at(-21)->addHours($moduleNumber),
                'archived_at' => null,
                'deleted_at' => null,
            ];

            $mediaAttachmentRows[] = [
                'id' => $this->id($this->coverAttachmentKey($module['key'])),
                'company_id' => $company->id,
                'media_asset_id' => $this->id('cover_advanced_japanese'),
                'attachable_type' => 'lms_course',
                'attachable_id' => $courseId,
                'purpose' => 'cover',
                'display_order' => 1,
            ];

            $moduleRows[] = [
                'id' => $this->id($this->moduleKey($module['key'])),
                'company_id' => $company->id,
                'course_id' => $courseId,
                'title' => 'Lộ trình 12 bài',
                'description' => $module['description'],
                'display_order' => 1,
                'status' => 'published',
                'deleted_at' => null,
            ];

            for ($lessonNumber = 1; $lessonNumber <= self::LESSONS_PER_MODULE; $lessonNumber++) {
                $lessonType = $this->lessonType($lessonNumber);
                $lessonKey = $this->lessonKey($module['key'], $lessonNumber);

                $lessonRows[] = [
                    'id' => $this->id($lessonKey),
                    'company_id' => $company->id,
                    'course_id' => $courseId,
                    'module_id' => $this->id($this->moduleKey($module['key'])),
                    'title' => $this->lessonTitle($module, $lessonNumber),
                    'slug' => $this->lessonSlug($module['key'], $lessonNumber),
                    'lesson_type' => $lessonType,
                    'display_order' => $lessonNumber,
                    'estimated_duration_minutes' => $this->estimatedDuration($lessonType),
                    'is_free_preview' => $moduleNumber === 1 && $lessonNumber === 1,
                    'status' => 'published',
                    'deleted_at' => null,
                ];

                if ($lessonType === 'text') {
                    $textRows[] = [
                        'id' => $this->id($this->textKey($module['key'], $lessonNumber)),
                        'company_id' => $company->id,
                        'lesson_id' => $this->id($lessonKey),
                        'body_md' => $this->lessonBody($module, $lessonNumber),
                    ];
                }

                if ($lessonType === 'flashcard') {
                    $deckKey = $this->flashcardKey($module['key'], $lessonNumber).':deck';
                    $versionKey = $this->flashcardKey($module['key'], $lessonNumber).':v1';
                    $cards = $this->flashcardsForModule($module, $lessonNumber);
                    $snapshotCards = collect($cards)
                        ->map(fn (array $card, int $index): array => [
                            'id' => $this->id("{$deckKey}:card:{$index}"),
                            'front' => $card['front'],
                            'back' => $card['back'],
                            'hint' => null,
                            'media' => [],
                            'display_order' => $index,
                        ])
                        ->values()
                        ->all();
                    $snapshot = [
                        'deck' => [
                            'id' => $this->id($deckKey),
                            'title' => $this->lessonTitle($module, $lessonNumber),
                            'slug' => $this->lessonSlug($module['key'], $lessonNumber).'-deck',
                            'description' => "Flashcards for {$module['title']} lesson {$lessonNumber}.",
                            'language' => 'ja',
                            'visibility' => 'company',
                        ],
                        'cards' => $snapshotCards,
                    ];
                    $flashcardDeckRows[] = [
                        'id' => $this->id($deckKey),
                        'company_id' => $company->id,
                        'title' => $this->lessonTitle($module, $lessonNumber),
                        'slug' => $this->lessonSlug($module['key'], $lessonNumber).'-deck',
                        'description' => "Flashcards for {$module['title']} lesson {$lessonNumber}.",
                        'language' => 'ja',
                        'status' => 'published',
                        'visibility' => 'company',
                        'created_by' => $users['teacher']->id,
                        'published_at' => $this->at(-20),
                        'deleted_at' => null,
                    ];
                    foreach ($snapshotCards as $card) {
                        $flashcardCardRows[] = [
                            'id' => $card['id'],
                            'company_id' => $company->id,
                            'deck_id' => $this->id($deckKey),
                            'front_md' => $card['front'],
                            'back_md' => $card['back'],
                            'hint_md' => null,
                            'media_json' => $this->json([]),
                            'display_order' => $card['display_order'],
                        ];
                    }
                    $flashcardVersionRows[] = [
                        'id' => $this->id($versionKey),
                        'company_id' => $company->id,
                        'deck_id' => $this->id($deckKey),
                        'version_no' => 1,
                        'snapshot_json' => $this->json($snapshot),
                        'created_by' => $users['teacher']->id,
                        'created_at' => $this->at(-20),
                    ];
                    $flashcardRows[] = [
                        'id' => $this->id($this->flashcardKey($module['key'], $lessonNumber)),
                        'company_id' => $company->id,
                        'lesson_id' => $this->id($lessonKey),
                        'flashcard_deck_id' => $this->id($deckKey),
                        'flashcard_deck_version_id' => $this->id($versionKey),
                        'flashcard_snapshot_json' => $this->json($snapshot),
                    ];
                }
            }

            $revisionRows[] = [
                'id' => $this->id($this->revisionKey($module['key'])),
                'company_id' => $company->id,
                'course_id' => $courseId,
                'revision_no' => 1,
                'title' => "{$module['title']} v1",
                'snapshot_json' => $this->json([
                    'modules' => 1,
                    'lessons' => self::LESSONS_PER_MODULE,
                    'quiz_lessons' => count($this->quizLessonNumbers()),
                    'flashcard_lessons' => count($this->flashcardLessonNumbers()),
                    'published_by' => 'advanced.sensei@example.com',
                ]),
                'published_by' => $users['teacher']->id,
                'published_at' => $this->at(-20)->addHours($moduleNumber),
                'status' => 'active',
            ];
        }

        $this->upsert('lms_courses', $courseRows);
        $this->upsert('lms_media_attachments', $mediaAttachmentRows);
        $this->upsert('lms_course_modules', $moduleRows);
        $this->upsert('lms_lessons', $lessonRows);
        $this->upsert('lms_lesson_texts', $textRows);
        $this->upsert('lms_flashcard_decks', $flashcardDeckRows);
        $this->upsert('lms_flashcard_cards', $flashcardCardRows);
        $this->upsert('lms_flashcard_deck_versions', $flashcardVersionRows, timestamps: false);
        $this->upsert('lms_lesson_flashcard_bindings', $flashcardRows);
        $this->upsert('lms_course_revisions', $revisionRows);
    }

    /**
     * @param  array{teacher: User, assistant: User, admin: User|null, students: list<User>}  $users
     */
    private function seedAssessments(Company $company, array $users): void
    {
        $questionRows = [];
        $questionVersionRows = [];
        $quizRows = [];
        $quizVersionRows = [];
        $sectionRows = [];
        $settingRows = [];
        $itemRows = [];
        $bindingRows = [];

        foreach ($this->advancedModules() as $module) {
            foreach ($this->quizLessonNumbers() as $lessonNumber) {
                $quizKey = $this->quizKey($module['key'], $lessonNumber);
                $sectionKey = $this->quizSectionKey($module['key'], $lessonNumber);
                $quizSnapshot = $this->advancedQuizSnapshot($module, $lessonNumber);

                $quizRows[] = [
                    'id' => $this->id($quizKey),
                    'company_id' => $company->id,
                    'title' => $this->quizTitle($module, $lessonNumber),
                    'description' => "Quiz 20 câu cho {$module['focus']}.",
                    'quiz_type' => $lessonNumber === 12 ? 'graded_quiz' : 'checkpoint',
                    'status' => 'published',
                    'visibility' => 'company',
                    'created_by' => $users['teacher']->id,
                    'published_at' => $this->at(-18),
                    'deleted_at' => null,
                ];

                $quizVersionRows[] = [
                    'id' => $this->id($this->quizVersionKey($module['key'], $lessonNumber)),
                    'company_id' => $company->id,
                    'quiz_id' => $this->id($quizKey),
                    'version_no' => 1,
                    'snapshot_json' => $this->json($quizSnapshot),
                    'created_by' => $users['teacher']->id,
                    'created_at' => $this->at(-18),
                ];

                $sectionRows[] = [
                    'id' => $this->id($sectionKey),
                    'company_id' => $company->id,
                    'quiz_id' => $this->id($quizKey),
                    'title' => 'Advanced application',
                    'display_order' => 1,
                ];

                $settingRows[] = [
                    'id' => $this->id($this->quizSettingKey($module['key'], $lessonNumber)),
                    'company_id' => $company->id,
                    'quiz_id' => $this->id($quizKey),
                    'time_limit_minutes' => 45,
                    'attempt_limit' => 2,
                    'available_from' => $this->at(-10),
                    'available_until' => $this->at(75),
                    'shuffle_questions' => true,
                    'shuffle_choices' => true,
                    'randomize_sections' => false,
                    'pass_score' => 14,
                    'grading_mode' => 'auto',
                    'question_selection_mode' => 'fixed',
                    'question_count' => self::QUIZ_QUESTION_COUNT,
                    'show_result_policy' => 'after_submit',
                    'review_policy_json' => $this->json(['show_correct_answers' => true, 'show_explanations' => true]),
                ];

                for ($questionNumber = 1; $questionNumber <= self::QUIZ_QUESTION_COUNT; $questionNumber++) {
                    $questionKey = $this->questionKey($module['key'], $lessonNumber, $questionNumber);
                    $questionVersionKey = $this->questionVersionKey($module['key'], $lessonNumber, $questionNumber);
                    $itemKey = $this->quizItemKey($module['key'], $lessonNumber, $questionNumber);
                    $questionSnapshot = $this->advancedQuestionSnapshot($module, $lessonNumber, $questionNumber);

                    $questionRows[] = [
                        'id' => $this->id($questionKey),
                        'company_id' => $company->id,
                        'subject_id' => $this->id('subject_japanese'),
                        'level_id' => $this->id($module['levelKey']),
                        'topic_id' => $this->id($module['topicKey']),
                        'parent_question_id' => null,
                        'question_type' => 'single_choice',
                        'prompt_md' => $questionSnapshot['prompt_md'],
                        'stimulus_json' => null,
                        'choices_json' => $this->json($questionSnapshot['choices_json']),
                        'correct_answer_json' => $this->json($questionSnapshot['correct_answer_json']),
                        'answer_schema_json' => null,
                        'explanation_md' => $questionSnapshot['explanation_md'],
                        'points' => 1,
                        'difficulty' => 'advanced',
                        'grading_method' => 'auto',
                        'metadata_json' => $this->json(['module' => $module['key'], 'lesson_number' => $lessonNumber]),
                        'status' => 'published',
                        'visibility' => 'company',
                        'created_by' => $users['teacher']->id,
                        'deleted_at' => null,
                    ];

                    $questionVersionRows[] = [
                        'id' => $this->id($questionVersionKey),
                        'company_id' => $company->id,
                        'question_id' => $this->id($questionKey),
                        'version_no' => 1,
                        'snapshot_json' => $this->json($questionSnapshot),
                        'created_by' => $users['teacher']->id,
                        'created_at' => $this->at(-18),
                    ];

                    $itemRows[] = [
                        'id' => $this->id($itemKey),
                        'company_id' => $company->id,
                        'quiz_id' => $this->id($quizKey),
                        'section_id' => $this->id($sectionKey),
                        'item_type' => 'fixed_question',
                        'question_id' => $this->id($questionKey),
                        'question_version_id' => $this->id($questionVersionKey),
                        'pool_filter_json' => null,
                        'draw_count' => null,
                        'display_order' => $questionNumber,
                        'points' => 1,
                        'is_required' => true,
                        'settings_json' => $this->json(['randomize_choices' => true]),
                    ];
                }

                $bindingRows[] = [
                    'id' => $this->id($this->quizBindingKey($module['key'], $lessonNumber)),
                    'company_id' => $company->id,
                    'lesson_id' => $this->id($this->lessonKey($module['key'], $lessonNumber)),
                    'quiz_id' => $this->id($quizKey),
                    'quiz_version_id' => $this->id($this->quizVersionKey($module['key'], $lessonNumber)),
                    'quiz_snapshot_json' => $this->json($quizSnapshot),
                ];
            }
        }

        $this->upsert('lms_question_bank_questions', $questionRows);
        $this->upsert('lms_question_versions', $questionVersionRows, timestamps: false);
        $this->upsert('lms_quizzes', $quizRows);
        $this->upsert('lms_quiz_versions', $quizVersionRows, timestamps: false);
        $this->upsert('lms_quiz_sections', $sectionRows);
        $this->upsert('lms_quiz_settings', $settingRows);
        $this->upsert('lms_quiz_question_items', $itemRows);
        $this->upsert('lms_lesson_quiz_bindings', $bindingRows);
    }

    /**
     * @param  array{teacher: User, assistant: User, admin: User|null, students: list<User>}  $users
     */
    private function seedClassroom(Company $company, array $users): void
    {
        $this->upsert('lms_classrooms', [[
            'id' => $this->id('class_advanced_japanese'),
            'company_id' => $company->id,
            'name' => 'Lớp tiếng Nhật nâng cao N2-N1',
            'code' => 'JPN-ADV-N2N1-2026',
            'description' => 'Lớp quy mô lớn cho học viên luyện JLPT nâng cao, đọc hiểu học thuật, hội thoại công việc, và viết luận.',
            'status' => 'active',
            'starts_at' => $this->at(-7),
            'ends_at' => $this->at(90),
            'created_by' => $users['teacher']->id,
            'updated_by' => $users['assistant']->id,
            'deleted_at' => null,
        ]]);

        $classroomCourseRows = [];

        foreach ($this->advancedModules() as $moduleOrder => $module) {
            $moduleNumber = $moduleOrder + 1;
            $classroomCourseRows[] = [
                'id' => $this->id($this->classCourseKey($module['key'])),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_advanced_japanese'),
                'course_id' => $this->id($this->courseKey($module['key'])),
                'course_revision_id' => $this->id($this->revisionKey($module['key'])),
                'course_snapshot_json' => $this->json(['course_title' => $module['title'], 'revision_no' => 1]),
                'display_order' => $moduleNumber,
                'starts_at' => $this->at(-7)->addDays($moduleOrder * 7),
                'ends_at' => $this->at(90),
                'status' => 'active',
                'created_by' => $users['teacher']->id,
            ];
        }

        $this->upsert('lms_classroom_courses', $classroomCourseRows);

        $memberRows = [
            [
                'id' => $this->id('member_advanced_teacher'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_advanced_japanese'),
                'user_id' => $users['teacher']->id,
                'student_code' => null,
                'position_code' => 'teacher',
                'status' => 'active',
                'source' => 'manual',
                'invited_by' => null,
                'joined_at' => $this->at(-7),
                'left_at' => null,
            ],
            [
                'id' => $this->id('member_advanced_assistant'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_advanced_japanese'),
                'user_id' => $users['assistant']->id,
                'student_code' => null,
                'position_code' => 'assistant_teacher',
                'status' => 'active',
                'source' => 'manual',
                'invited_by' => $users['teacher']->id,
                'joined_at' => $this->at(-7),
                'left_at' => null,
            ],
        ];

        $studentCodeOffset = $users['admin'] instanceof User ? 1 : 0;

        if ($users['admin'] instanceof User) {
            $memberRows[] = [
                'id' => $this->id('member_advanced_admin'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_advanced_japanese'),
                'user_id' => $users['admin']->id,
                'student_code' => $this->studentCode(1),
                'position_code' => 'student',
                'status' => 'active',
                'source' => 'manual',
                'invited_by' => $users['teacher']->id,
                'joined_at' => $this->at(-6),
                'left_at' => null,
            ];
        }

        foreach ($users['students'] as $index => $student) {
            $number = $index + 1;
            $memberRows[] = [
                'id' => $this->id('member_advanced_student_'.$this->studentNumber($number)),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_advanced_japanese'),
                'user_id' => $student->id,
                'student_code' => $this->studentCode($number + $studentCodeOffset),
                'position_code' => 'student',
                'status' => 'active',
                'source' => $number % 3 === 0 ? 'invitation' : 'manual',
                'invited_by' => $number % 2 === 0 ? $users['assistant']->id : $users['teacher']->id,
                'joined_at' => $this->at(-6)->addHours($number % 24),
                'left_at' => null,
            ];
        }

        $this->upsert('lms_classroom_members', $memberRows);
    }

    /**
     * @param  array{teacher: User, assistant: User, admin: User|null, students: list<User>}  $users
     */
    private function seedLearnerRuntime(Company $company, array $users): void
    {
        $enrollmentRows = [];
        $progressRows = [];

        if ($users['admin'] instanceof User) {
            foreach ($this->advancedModules() as $moduleOrder => $module) {
                $completedLessons = min(self::LESSONS_PER_MODULE, 2 + ($moduleOrder * 2));
                $enrollmentRows[] = [
                    'id' => $this->id($this->adminEnrollmentKey($module['key'])),
                    'company_id' => $company->id,
                    'user_id' => $users['admin']->id,
                    'course_id' => $this->id($this->courseKey($module['key'])),
                    'classroom_id' => $this->id('class_advanced_japanese'),
                    'classroom_course_id' => $this->id($this->classCourseKey($module['key'])),
                    'source_type' => 'classroom',
                    'status' => 'active',
                    'enrolled_at' => $this->at(-6)->addHours($moduleOrder),
                    'completed_at' => null,
                ];
                $progressRows[] = [
                    'id' => $this->id($this->adminProgressKey($module['key'])),
                    'company_id' => $company->id,
                    'user_id' => $users['admin']->id,
                    'course_id' => $this->id($this->courseKey($module['key'])),
                    'classroom_id' => $this->id('class_advanced_japanese'),
                    'progress_percent' => round($completedLessons / self::LESSONS_PER_MODULE * 100, 2),
                    'completed_lessons' => $completedLessons,
                    'total_lessons' => self::LESSONS_PER_MODULE,
                    'last_activity_at' => $this->at(0),
                    'status' => $completedLessons === self::LESSONS_PER_MODULE ? 'completed' : 'in_progress',
                ];
            }
        }

        foreach ($users['students'] as $index => $student) {
            $number = $index + 1;
            $studentNumber = $this->studentNumber($number);

            foreach ($this->advancedModules() as $moduleOrder => $module) {
                $completedLessons = ($number + ($moduleOrder * 3)) % (self::LESSONS_PER_MODULE + 1);

                $enrollmentRows[] = [
                    'id' => $this->id($this->studentEnrollmentKey($module['key'], $studentNumber)),
                    'company_id' => $company->id,
                    'user_id' => $student->id,
                    'course_id' => $this->id($this->courseKey($module['key'])),
                    'classroom_id' => $this->id('class_advanced_japanese'),
                    'classroom_course_id' => $this->id($this->classCourseKey($module['key'])),
                    'source_type' => 'classroom',
                    'status' => 'active',
                    'enrolled_at' => $this->at(-6)->addHours(($number + $moduleOrder) % 24),
                    'completed_at' => null,
                ];

                $progressRows[] = [
                    'id' => $this->id($this->studentProgressKey($module['key'], $studentNumber)),
                    'company_id' => $company->id,
                    'user_id' => $student->id,
                    'course_id' => $this->id($this->courseKey($module['key'])),
                    'classroom_id' => $this->id('class_advanced_japanese'),
                    'progress_percent' => round($completedLessons / self::LESSONS_PER_MODULE * 100, 2),
                    'completed_lessons' => $completedLessons,
                    'total_lessons' => self::LESSONS_PER_MODULE,
                    'last_activity_at' => $this->at(-(($number + $moduleOrder) % 10)),
                    'status' => $completedLessons === 0 ? 'not_started' : ($completedLessons === self::LESSONS_PER_MODULE ? 'completed' : 'in_progress'),
                ];
            }
        }

        $this->upsert('lms_enrollments', $enrollmentRows);
        $this->upsert('lms_progress', $progressRows);
    }

    /**
     * @param  array{teacher: User, assistant: User, admin: User|null, students: list<User>}  $users
     */
    private function seedReporting(Company $company, array $users): void
    {
        $statDate = $this->at(0)->toDateString();
        $adminLearnerCount = $users['admin'] instanceof User ? 1 : 0;

        $this->upsert('lms_classroom_stats', [[
            'id' => $this->id('classroom_stats_advanced_japanese'),
            'company_id' => $company->id,
            'classroom_id' => $this->id('class_advanced_japanese'),
            'stat_date' => $statDate,
            'learner_count' => self::STUDENT_COUNT + $adminLearnerCount,
            'active_learner_count' => self::STUDENT_COUNT + $adminLearnerCount,
            'completion_rate' => 48.5,
            'pending_submission_count' => 0,
            'overdue_assignment_count' => 0,
            'ungraded_submission_count' => 0,
            'metrics_json' => $this->json(['programs' => self::MODULE_COUNT, 'generated_students' => self::STUDENT_COUNT, 'admin_student' => $users['admin'] instanceof User]),
            'refreshed_at' => $this->at(0),
        ]]);

        $courseStatRows = [];
        $learnerStatRows = [];

        foreach ($this->advancedModules() as $moduleOrder => $module) {
            $courseStatRows[] = [
                'id' => $this->id($this->courseStatsKey($module['key'])),
                'company_id' => $company->id,
                'course_id' => $this->id($this->courseKey($module['key'])),
                'stat_date' => $statDate,
                'attached_classroom_count' => 1,
                'learner_count' => self::STUDENT_COUNT + $adminLearnerCount,
                'average_completion_rate' => 48.5,
                'completed_learner_count' => 0,
                'metrics_json' => $this->json(['modules' => 1, 'lessons' => self::LESSONS_PER_MODULE]),
                'refreshed_at' => $this->at(0),
            ];

            if ($users['admin'] instanceof User) {
                $completedLessons = min(self::LESSONS_PER_MODULE, 2 + ($moduleOrder * 2));
                $learnerStatRows[] = [
                    'id' => $this->id($this->adminLearnerStatsKey($module['key'])),
                    'company_id' => $company->id,
                    'user_id' => $users['admin']->id,
                    'classroom_id' => $this->id('class_advanced_japanese'),
                    'course_id' => $this->id($this->courseKey($module['key'])),
                    'stat_date' => $statDate,
                    'progress_percent' => round($completedLessons / self::LESSONS_PER_MODULE * 100, 2),
                    'completed_lessons_count' => $completedLessons,
                    'pending_assignments_count' => 0,
                    'overdue_assignments_count' => 0,
                    'unread_feedback_count' => 0,
                    'metrics_json' => $this->json(['seed' => 'advanced_japanese']),
                    'refreshed_at' => $this->at(0),
                ];
            }
        }

        $this->upsert('lms_course_stats', $courseStatRows);

        if ($learnerStatRows !== []) {
            $this->upsert('lms_learner_stats', $learnerStatRows);
        }
    }

    /**
     * @return list<array{key: string, title: string, description: string, focus: string, levelKey: string, topicKey: string}>
     */
    private function advancedModules(): array
    {
        return [
            [
                'key' => 'academic_discussion',
                'title' => 'Chương trình 1: Thảo luận học thuật nâng cao',
                'description' => 'Luyện cấu trúc lập luận, phản biện, và mở rộng quan điểm trong hội thoại dài.',
                'focus' => 'thảo luận học thuật',
                'levelKey' => 'level_n2',
                'topicKey' => 'topic_conversation',
            ],
            [
                'key' => 'kanji_context',
                'title' => 'Chương trình 2: Kanji trong ngữ cảnh chuyên sâu',
                'description' => 'Đọc kanji theo cụm nghĩa, sắc thái trang trọng, và ngữ cảnh báo chí.',
                'focus' => 'kanji ngữ cảnh',
                'levelKey' => 'level_n2',
                'topicKey' => 'topic_kanji',
            ],
            [
                'key' => 'reading_analysis',
                'title' => 'Chương trình 3: Đọc hiểu nghị luận và báo chí',
                'description' => 'Phân tích cấu trúc đoạn văn, luận điểm, hàm ý, và từ nối cấp N2/N1.',
                'focus' => 'đọc hiểu nghị luận',
                'levelKey' => 'level_n1',
                'topicKey' => 'topic_reading',
            ],
            [
                'key' => 'business_listening',
                'title' => 'Chương trình 4: Nghe hiểu công việc và phỏng vấn',
                'description' => 'Luyện nghe hội thoại tốc độ tự nhiên, kính ngữ, báo cáo, và điều phối cuộc họp.',
                'focus' => 'nghe hiểu công việc',
                'levelKey' => 'level_n2',
                'topicKey' => 'topic_listening',
            ],
            [
                'key' => 'advanced_writing',
                'title' => 'Chương trình 5: Viết luận và trình bày quan điểm',
                'description' => 'Xây dàn ý, viết đoạn nghị luận, tóm tắt dữ liệu, và chỉnh văn phong trang trọng.',
                'focus' => 'viết luận nâng cao',
                'levelKey' => 'level_n1',
                'topicKey' => 'topic_writing',
            ],
        ];
    }

    /**
     * @return list<int>
     */
    private function flashcardLessonNumbers(): array
    {
        return [3, 9];
    }

    /**
     * @return list<int>
     */
    private function quizLessonNumbers(): array
    {
        return [6, 12];
    }

    private function lessonType(int $lessonNumber): string
    {
        if (in_array($lessonNumber, $this->flashcardLessonNumbers(), true)) {
            return 'flashcard';
        }

        if (in_array($lessonNumber, $this->quizLessonNumbers(), true)) {
            return 'quiz';
        }

        return 'text';
    }

    private function estimatedDuration(string $lessonType): int
    {
        return match ($lessonType) {
            'flashcard' => 20,
            'quiz' => 45,
            default => 35,
        };
    }

    /**
     * @param  array{key: string, title: string, description: string, focus: string, levelKey: string, topicKey: string}  $module
     */
    private function lessonTitle(array $module, int $lessonNumber): string
    {
        $titles = [
            1 => 'Khởi động chiến lược',
            2 => 'Mẫu câu trọng tâm',
            3 => 'Flashcard thuật ngữ',
            4 => 'Phân tích ví dụ dài',
            5 => 'Luyện biến đổi sắc thái',
            6 => 'Quiz giữa chương',
            7 => 'Ứng dụng theo tình huống',
            8 => 'Tổng hợp lỗi thường gặp',
            9 => 'Flashcard mở rộng',
            10 => 'Thực hành tốc độ cao',
            11 => 'Bài đọc và phản hồi',
            12 => 'Quiz tổng kết chương',
        ];

        return "{$titles[$lessonNumber]}: {$module['focus']}";
    }

    /**
     * @param  array{key: string, title: string, description: string, focus: string, levelKey: string, topicKey: string}  $module
     */
    private function lessonBody(array $module, int $lessonNumber): string
    {
        return "# {$this->lessonTitle($module, $lessonNumber)}\n\n"
            ."Mục tiêu: xử lý {$module['focus']} ở cấp độ nâng cao với tốc độ tự nhiên.\n\n"
            ."- Nhận diện ý chính, sắc thái, và chủ đích của người nói/người viết.\n"
            ."- Ghi lại 5 mẫu diễn đạt quan trọng bằng tiếng Nhật.\n"
            ."- Viết hoặc nói lại quan điểm cá nhân bằng văn phong trang trọng.\n\n"
            .'Bài tập nhanh: chọn một ví dụ thực tế và chuyển đổi sang cách diễn đạt phù hợp với bối cảnh công việc hoặc học thuật.';
    }

    /**
     * @param  array{key: string, title: string, description: string, focus: string, levelKey: string, topicKey: string}  $module
     * @return list<array{front: string, back: string}>
     */
    private function flashcardsForModule(array $module, int $lessonNumber): array
    {
        $bank = $this->advancedFlashcardBank();
        $cards = [];
        $offset = ($lessonNumber + strlen($module['key'])) % count($bank);

        for ($number = 0; $number < self::FLASHCARD_COUNT; $number++) {
            $card = $bank[($offset + $number) % count($bank)];
            $cards[] = [
                'front' => $card['front'],
                'back' => "{$card['back']} ({$module['focus']})",
            ];
        }

        return $cards;
    }

    /**
     * @return list<array{front: string, back: string}>
     */
    private function advancedFlashcardBank(): array
    {
        return [
            ['front' => '〜に伴って', 'back' => 'cùng với / as ...'],
            ['front' => '〜をめぐって', 'back' => 'xoay quanh vấn đề ...'],
            ['front' => '〜に基づいて', 'back' => 'dựa trên ...'],
            ['front' => '〜を踏まえて', 'back' => 'sau khi cân nhắc ...'],
            ['front' => '〜に反して', 'back' => 'trái với ...'],
            ['front' => '〜にかかわらず', 'back' => 'bất kể ...'],
            ['front' => '〜ざるを得ない', 'back' => 'không thể không ...'],
            ['front' => '〜に越したことはない', 'back' => 'không gì tốt hơn là ...'],
            ['front' => '〜ものの', 'back' => 'mặc dù ... nhưng ...'],
            ['front' => '〜とは限らない', 'back' => 'không hẳn là ...'],
            ['front' => '〜にほかならない', 'back' => 'chính là ...'],
            ['front' => '〜を余儀なくされる', 'back' => 'buộc phải ...'],
            ['front' => '〜かねない', 'back' => 'có nguy cơ ...'],
            ['front' => '〜に至るまで', 'back' => 'đến tận ...'],
            ['front' => '〜に先立って', 'back' => 'trước khi ...'],
            ['front' => '〜に即して', 'back' => 'phù hợp với ...'],
            ['front' => '〜を契機に', 'back' => 'nhân dịp / lấy làm bước ngoặt'],
            ['front' => '〜を問わず', 'back' => 'không phân biệt ...'],
            ['front' => '〜に照らして', 'back' => 'xét theo ...'],
            ['front' => '〜まい', 'back' => 'sẽ không / chắc không ...'],
            ['front' => '〜べく', 'back' => 'để ...'],
            ['front' => '〜がたい', 'back' => 'khó mà ...'],
            ['front' => '〜に耐える', 'back' => 'đáng / chịu được ...'],
            ['front' => '〜を皮切りに', 'back' => 'bắt đầu với ...'],
            ['front' => '〜を背景に', 'back' => 'với bối cảnh ...'],
            ['front' => '〜に拍車をかける', 'back' => 'đẩy nhanh / làm trầm trọng thêm'],
            ['front' => '〜の一途をたどる', 'back' => 'ngày càng theo một chiều hướng'],
            ['front' => '〜に歯止めをかける', 'back' => 'kiềm chế / ngăn lại'],
            ['front' => '〜を見据える', 'back' => 'nhìn xa tới ...'],
            ['front' => '〜に異を唱える', 'back' => 'phản đối / nêu ý kiến khác'],
            ['front' => '〜を裏付ける', 'back' => 'chứng minh / củng cố'],
            ['front' => '〜を促す', 'back' => 'thúc đẩy ...'],
            ['front' => '〜を妨げる', 'back' => 'cản trở ...'],
            ['front' => '〜を左右する', 'back' => 'quyết định / ảnh hưởng mạnh'],
            ['front' => '〜を念頭に置く', 'back' => 'ghi nhớ / cân nhắc ...'],
            ['front' => '〜に着目する', 'back' => 'chú ý vào ...'],
            ['front' => '〜を巡る議論', 'back' => 'tranh luận quanh ...'],
            ['front' => '〜の是非', 'back' => 'đúng sai / nên hay không nên'],
            ['front' => '〜に波及する', 'back' => 'lan sang / ảnh hưởng tới'],
            ['front' => '〜を見直す', 'back' => 'xem xét lại ...'],
        ];
    }

    /**
     * @param  array{key: string, title: string, description: string, focus: string, levelKey: string, topicKey: string}  $module
     * @return array<string, mixed>
     */
    private function advancedQuizSnapshot(array $module, int $lessonNumber): array
    {
        $items = [];

        for ($questionNumber = 1; $questionNumber <= self::QUIZ_QUESTION_COUNT; $questionNumber++) {
            $items[] = [
                'id' => $this->id($this->quizItemKey($module['key'], $lessonNumber, $questionNumber)),
                'question_id' => $this->id($this->questionKey($module['key'], $lessonNumber, $questionNumber)),
                'question_version_id' => $this->id($this->questionVersionKey($module['key'], $lessonNumber, $questionNumber)),
                'section_id' => $this->id($this->quizSectionKey($module['key'], $lessonNumber)),
                'display_order' => $questionNumber,
                'points' => 1,
                'question_snapshot' => $this->advancedQuestionSnapshot($module, $lessonNumber, $questionNumber),
            ];
        }

        return [
            'quiz' => [
                'id' => $this->id($this->quizKey($module['key'], $lessonNumber)),
                'title' => $this->quizTitle($module, $lessonNumber),
                'description' => "Quiz 20 câu cho {$module['focus']}.",
                'quiz_type' => $lessonNumber === 12 ? 'graded_quiz' : 'checkpoint',
            ],
            'settings' => [
                'time_limit_minutes' => 45,
                'attempt_limit' => 2,
                'pass_score' => 14,
                'show_result_policy' => 'after_submit',
                'review_policy_json' => [
                    'show_correct_answers' => true,
                    'show_explanations' => true,
                ],
            ],
            'items' => $items,
        ];
    }

    /**
     * @param  array{key: string, title: string, description: string, focus: string, levelKey: string, topicKey: string}  $module
     * @return array{prompt_md: string, question_type: string, choices_json: list<array{key: string, text: string}>, correct_answer_json: array{key: string}, explanation_md: string, grading_method: string, points: int}
     */
    private function advancedQuestionSnapshot(array $module, int $lessonNumber, int $questionNumber): array
    {
        $term = $this->advancedQuestionTerms()[($questionNumber - 1) % count($this->advancedQuestionTerms())];

        return [
            'prompt_md' => "Bài {$lessonNumber} - Câu {$questionNumber}: Chọn cách diễn đạt phù hợp nhất với {$module['focus']} cho ý '{$term['meaning']}'.",
            'question_type' => 'single_choice',
            'choices_json' => [
                ['key' => 'a', 'text' => $term['answer']],
                ['key' => 'b', 'text' => $term['distractor_one']],
                ['key' => 'c', 'text' => $term['distractor_two']],
                ['key' => 'd', 'text' => $term['distractor_three']],
            ],
            'correct_answer_json' => ['key' => 'a'],
            'explanation_md' => "{$term['answer']} phù hợp nhất với ngữ cảnh {$module['focus']}.",
            'grading_method' => 'auto',
            'points' => 1,
        ];
    }

    /**
     * @return list<array{meaning: string, answer: string, distractor_one: string, distractor_two: string, distractor_three: string}>
     */
    private function advancedQuestionTerms(): array
    {
        return [
            ['meaning' => 'dựa trên dữ liệu', 'answer' => 'データに基づいて', 'distractor_one' => 'データを除いて', 'distractor_two' => 'データに逆らって', 'distractor_three' => 'データを怠って'],
            ['meaning' => 'không thể tránh khỏi quyết định', 'answer' => '判断せざるを得ない', 'distractor_one' => '判断しかねない', 'distractor_two' => '判断に耐えない', 'distractor_three' => '判断を問わない'],
            ['meaning' => 'xét theo bối cảnh xã hội', 'answer' => '社会的背景に照らして', 'distractor_one' => '社会的背景を妨げて', 'distractor_two' => '社会的背景を促して', 'distractor_three' => '社会的背景に限って'],
            ['meaning' => 'xoay quanh chính sách mới', 'answer' => '新方針をめぐって', 'distractor_one' => '新方針を皮切りに', 'distractor_two' => '新方針を踏まなくて', 'distractor_three' => '新方針に背いて'],
            ['meaning' => 'có nguy cơ gây hiểu lầm', 'answer' => '誤解を招きかねない', 'distractor_one' => '誤解を招くまい', 'distractor_two' => '誤解を招くべく', 'distractor_three' => '誤解を招きがたい'],
            ['meaning' => 'thúc đẩy thảo luận', 'answer' => '議論を促す', 'distractor_one' => '議論を妨げる', 'distractor_two' => '議論を見直す', 'distractor_three' => '議論を余儀なくする'],
            ['meaning' => 'cản trở tiến độ', 'answer' => '進捗を妨げる', 'distractor_one' => '進捗を裏付ける', 'distractor_two' => '進捗を問わない', 'distractor_three' => '進捗に着目する'],
            ['meaning' => 'làm trầm trọng thêm vấn đề', 'answer' => '問題に拍車をかける', 'distractor_one' => '問題に歯止めをかける', 'distractor_two' => '問題を見据える', 'distractor_three' => '問題を念頭に置く'],
            ['meaning' => 'không phân biệt kinh nghiệm', 'answer' => '経験を問わず', 'distractor_one' => '経験に反して', 'distractor_two' => '経験を契機に', 'distractor_three' => '経験に至って'],
            ['meaning' => 'cân nhắc ý kiến trước đó', 'answer' => '先行意見を踏まえて', 'distractor_one' => '先行意見を妨げて', 'distractor_two' => '先行意見を余儀なくして', 'distractor_three' => '先行意見に耐えて'],
            ['meaning' => 'xem xét lại giả định', 'answer' => '前提を見直す', 'distractor_one' => '前提を裏付ける', 'distractor_two' => '前提に波及する', 'distractor_three' => '前提を促す'],
            ['meaning' => 'ảnh hưởng tới kết quả', 'answer' => '結果を左右する', 'distractor_one' => '結果を問わない', 'distractor_two' => '結果を余儀なくする', 'distractor_three' => '結果を唱える'],
            ['meaning' => 'chứng minh nhận định', 'answer' => '見解を裏付ける', 'distractor_one' => '見解を妨げる', 'distractor_two' => '見解を伴う', 'distractor_three' => '見解を耐える'],
            ['meaning' => 'phản đối đề xuất', 'answer' => '提案に異を唱える', 'distractor_one' => '提案に拍車をかける', 'distractor_two' => '提案に即する', 'distractor_three' => '提案に先立つ'],
            ['meaning' => 'với bối cảnh cải cách', 'answer' => '改革を背景に', 'distractor_one' => '改革を反して', 'distractor_two' => '改革を除いて', 'distractor_three' => '改革を怠って'],
            ['meaning' => 'trước khi công bố', 'answer' => '発表に先立って', 'distractor_one' => '発表に反して', 'distractor_two' => '発表にかかわらず', 'distractor_three' => '発表にほかならない'],
            ['meaning' => 'phù hợp với thực tế', 'answer' => '実態に即して', 'distractor_one' => '実態を問わず', 'distractor_two' => '実態をめぐって', 'distractor_three' => '実態を皮切りに'],
            ['meaning' => 'ngày càng tăng', 'answer' => '増加の一途をたどる', 'distractor_one' => '増加に歯止めをかける', 'distractor_two' => '増加を見直す', 'distractor_three' => '増加に異を唱える'],
            ['meaning' => 'kiềm chế rủi ro', 'answer' => 'リスクに歯止めをかける', 'distractor_one' => 'リスクに拍車をかける', 'distractor_two' => 'リスクを皮切りに', 'distractor_three' => 'リスクにほかならない'],
            ['meaning' => 'nhìn xa tới mục tiêu dài hạn', 'answer' => '長期目標を見据える', 'distractor_one' => '長期目標を妨げる', 'distractor_two' => '長期目標を余儀なくする', 'distractor_three' => '長期目標を怠る'],
        ];
    }

    /**
     * @param  array{key: string, title: string, description: string, focus: string, levelKey: string, topicKey: string}  $module
     */
    private function quizTitle(array $module, int $lessonNumber): string
    {
        return $lessonNumber === 12
            ? "Tổng kết {$module['focus']} - 20 câu"
            : "Checkpoint {$module['focus']} - 20 câu";
    }

    private function courseKey(string $moduleKey): string
    {
        return $moduleKey === 'academic_discussion'
            ? 'course_advanced_japanese'
            : 'course_advanced_'.$moduleKey;
    }

    private function courseSlug(string $moduleKey): string
    {
        return $moduleKey === 'academic_discussion'
            ? 'advanced-japanese-n2-n1-intensive'
            : 'advanced-japanese-n2-n1-'.str_replace('_', '-', $moduleKey);
    }

    private function revisionKey(string $moduleKey): string
    {
        return $moduleKey === 'academic_discussion'
            ? 'revision_advanced_japanese'
            : 'revision_advanced_'.$moduleKey;
    }

    private function classCourseKey(string $moduleKey): string
    {
        return $moduleKey === 'academic_discussion'
            ? 'class_course_advanced_japanese'
            : 'class_course_advanced_'.$moduleKey;
    }

    private function coverAttachmentKey(string $moduleKey): string
    {
        return $moduleKey === 'academic_discussion'
            ? 'attachment_cover_advanced_japanese'
            : 'attachment_cover_advanced_'.$moduleKey;
    }

    private function adminEnrollmentKey(string $moduleKey): string
    {
        return $moduleKey === 'academic_discussion'
            ? 'enrollment_advanced_admin'
            : 'enrollment_advanced_admin_'.$moduleKey;
    }

    private function adminProgressKey(string $moduleKey): string
    {
        return $moduleKey === 'academic_discussion'
            ? 'progress_advanced_admin'
            : 'progress_advanced_admin_'.$moduleKey;
    }

    private function studentEnrollmentKey(string $moduleKey, string $studentNumber): string
    {
        return $moduleKey === 'academic_discussion'
            ? 'enrollment_advanced_student_'.$studentNumber
            : 'enrollment_advanced_student_'.$studentNumber.'_'.$moduleKey;
    }

    private function studentProgressKey(string $moduleKey, string $studentNumber): string
    {
        return $moduleKey === 'academic_discussion'
            ? 'progress_advanced_student_'.$studentNumber
            : 'progress_advanced_student_'.$studentNumber.'_'.$moduleKey;
    }

    private function courseStatsKey(string $moduleKey): string
    {
        return $moduleKey === 'academic_discussion'
            ? 'course_stats_advanced_japanese'
            : 'course_stats_advanced_'.$moduleKey;
    }

    private function adminLearnerStatsKey(string $moduleKey): string
    {
        return $moduleKey === 'academic_discussion'
            ? 'learner_stats_advanced_admin'
            : 'learner_stats_advanced_admin_'.$moduleKey;
    }

    private function moduleKey(string $moduleKey): string
    {
        return 'module_advanced_'.$moduleKey;
    }

    private function lessonKey(string $moduleKey, int $lessonNumber): string
    {
        return 'lesson_advanced_'.$moduleKey.'_'.$this->lessonNumber($lessonNumber);
    }

    private function textKey(string $moduleKey, int $lessonNumber): string
    {
        return 'lesson_text_advanced_'.$moduleKey.'_'.$this->lessonNumber($lessonNumber);
    }

    private function flashcardKey(string $moduleKey, int $lessonNumber): string
    {
        return 'lesson_flashcard_advanced_'.$moduleKey.'_'.$this->lessonNumber($lessonNumber);
    }

    private function quizKey(string $moduleKey, int $lessonNumber): string
    {
        return 'quiz_advanced_'.$moduleKey.'_'.$this->lessonNumber($lessonNumber);
    }

    private function quizVersionKey(string $moduleKey, int $lessonNumber): string
    {
        return 'quiz_version_advanced_'.$moduleKey.'_'.$this->lessonNumber($lessonNumber);
    }

    private function quizSectionKey(string $moduleKey, int $lessonNumber): string
    {
        return 'quiz_section_advanced_'.$moduleKey.'_'.$this->lessonNumber($lessonNumber);
    }

    private function quizSettingKey(string $moduleKey, int $lessonNumber): string
    {
        return 'quiz_setting_advanced_'.$moduleKey.'_'.$this->lessonNumber($lessonNumber);
    }

    private function quizBindingKey(string $moduleKey, int $lessonNumber): string
    {
        return 'lesson_quiz_binding_advanced_'.$moduleKey.'_'.$this->lessonNumber($lessonNumber);
    }

    private function questionKey(string $moduleKey, int $lessonNumber, int $questionNumber): string
    {
        return 'question_advanced_'.$moduleKey.'_'.$this->lessonNumber($lessonNumber).'_'.$this->lessonNumber($questionNumber);
    }

    private function questionVersionKey(string $moduleKey, int $lessonNumber, int $questionNumber): string
    {
        return 'question_version_advanced_'.$moduleKey.'_'.$this->lessonNumber($lessonNumber).'_'.$this->lessonNumber($questionNumber);
    }

    private function quizItemKey(string $moduleKey, int $lessonNumber, int $questionNumber): string
    {
        return 'quiz_item_advanced_'.$moduleKey.'_'.$this->lessonNumber($lessonNumber).'_'.$this->lessonNumber($questionNumber);
    }

    private function lessonSlug(string $moduleKey, int $lessonNumber): string
    {
        return 'advanced-japanese-'.str_replace('_', '-', $moduleKey).'-'.$this->lessonNumber($lessonNumber);
    }

    private function lessonNumber(int $number): string
    {
        return str_pad((string) $number, 2, '0', STR_PAD_LEFT);
    }

    private function studentNumber(int $number): string
    {
        return str_pad((string) $number, 3, '0', STR_PAD_LEFT);
    }

    private function studentCode(int $number): string
    {
        // TODO: Replace this simple sequential code with the advanced student-code generator.
        return 'STU-'.$this->studentNumber($number);
    }

    private function id(string $key): string
    {
        $namespace = in_array($key, self::MASTER_TAXONOMY_KEYS, true)
            ? 'lms-master-data'
            : self::SEED_NAMESPACE;

        return Uuid7::forSeed($namespace, $key);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function upsert(string $table, array $rows, bool $timestamps = true): void
    {
        $now = $this->at(0);

        foreach ($rows as $row) {
            if ($timestamps) {
                $row['created_at'] ??= $now;
                $row['updated_at'] ??= $now;
            }

            DB::table($table)->updateOrInsert(['id' => $row['id']], $row);
        }
    }

    /**
     * @param  array<string, mixed>|array<int, mixed>  $value
     */
    private function json(array $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR);
    }

    private function at(int $days): CarbonImmutable
    {
        return CarbonImmutable::parse('2026-05-20 09:00:00', 'Asia/Ho_Chi_Minh')->addDays($days);
    }
}
