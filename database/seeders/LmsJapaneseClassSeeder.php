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

class LmsJapaneseClassSeeder extends Seeder
{
    private const DEMO_PASSWORD = 'Pass@123';

    private const DEMO_SEED_NAMESPACE = 'lms-japanese-class-demo';

    private const MASTER_TAXONOMY_KEYS = [
        'subject_japanese',
        'level_n5',
        'level_n4',
        'topic_greeting',
        'topic_hiragana',
    ];

    /**
     * @var array<int, array{key: string, name: string, email: string, role: Role, company: bool}>
     */
    private const LMS_USERS = [
        ['key' => 'teacher', 'name' => 'Sato Sensei', 'email' => 'sato.sensei@example.com', 'role' => Role::Staff, 'company' => true],
        ['key' => 'assistant', 'name' => 'Yuki Tutor', 'email' => 'yuki.tutor@example.com', 'role' => Role::Staff, 'company' => true],
        ['key' => 'supervisor', 'name' => 'Mai Supervisor', 'email' => 'mai.supervisor@example.com', 'role' => Role::Manager, 'company' => true],
        ['key' => 'monitor', 'name' => 'Linh Class Monitor', 'email' => 'linh.monitor@example.com', 'role' => Role::Guest, 'company' => true],
        ['key' => 'observer', 'name' => 'Ken Observer', 'email' => 'ken.observer@example.com', 'role' => Role::Staff, 'company' => true],
        ['key' => 'hana', 'name' => 'Hana Nguyen', 'email' => 'hana.learner@example.com', 'role' => Role::Guest, 'company' => true],
        ['key' => 'minh', 'name' => 'Minh Tran', 'email' => 'minh.learner@example.com', 'role' => Role::Guest, 'company' => true],
        ['key' => 'an', 'name' => 'An Pham', 'email' => 'an.learner@example.com', 'role' => Role::Guest, 'company' => true],
        ['key' => 'direct', 'name' => 'Direct JLPT Learner', 'email' => 'direct.jlpt@example.com', 'role' => Role::Guest, 'company' => false],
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

            $this->seedMedia($company, $users);
            $this->seedContent($company, $users);
            $this->seedAssessments($company, $users);
            $this->seedClassrooms($company, $users);
            $this->seedAssignments($company, $users);
            $this->seedLearnerRuntime($company, $users);
            $this->seedEngagement($company, $users);
            $this->seedReporting($company, $users);
        }, 3);
    }

    private function ensureRolesExist(): void
    {
        if (
            SpatieRole::query()->where('name', Role::Staff->value)->where('guard_name', 'web')->exists()
            && SpatiePermission::query()->where('name', 'lms.dashboard.view')->where('guard_name', 'web')->exists()
        ) {
            return;
        }

        $this->call(RolePermissionSeeder::class);
    }

    /**
     * @return array<string, User>
     */
    private function seedUsers(Company $company): array
    {
        $users = [];

        foreach (self::LMS_USERS as $demoUser) {
            $user = User::withTrashed()->updateOrCreate(
                ['email' => $demoUser['email']],
                [
                    'company_id' => $demoUser['company'] ? $company->id : null,
                    'name' => $demoUser['name'],
                    'password' => self::DEMO_PASSWORD,
                    'email_verified_at' => $this->at(-30),
                    'status' => UserStatus::Active,
                    'privacy_level' => 1,
                    'preferred_locale' => 'vi',
                    'preferred_answer_language' => 'ja',
                    'timezone' => 'Asia/Ho_Chi_Minh',
                    'last_login_at' => $demoUser['key'] === 'an' ? $this->at(-6) : $this->at(-1),
                ],
            );

            if ($user->trashed()) {
                $user->restore();
            }

            $user->syncRoles([$demoUser['role']->value]);
            $users[$demoUser['key']] = $user;
        }

        $admin = User::withTrashed()->updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'company_id' => $company->id,
                'name' => 'Super Admin',
                'password' => self::DEMO_PASSWORD,
                'email_verified_at' => $this->at(-30),
                'status' => UserStatus::Active,
                'privacy_level' => 1,
                'preferred_locale' => 'vi',
                'preferred_answer_language' => 'ja',
                'timezone' => 'Asia/Ho_Chi_Minh',
                'last_login_at' => $this->at(0),
            ],
        );

        if ($admin->trashed()) {
            $admin->restore();
        }

        if (! $admin->roles()->exists()) {
            $admin->assignRole(Role::SuperAdmin->value);
        }

        $users['admin'] = $admin;

        return $users;
    }

    /**
     * @param  array<string, User>  $users
     */
    private function seedMedia(Company $company, array $users): void
    {
        $this->upsert('lms_media_assets', [
            [
                'id' => $this->id('cover_n5'),
                'company_id' => $company->id,
                'disk' => 'public',
                'path' => 'lms/demo/japanese-n5-cover.jpg',
                'original_name' => 'japanese-n5-cover.jpg',
                'mime_type' => 'image/jpeg',
                'size_bytes' => 245760,
                'checksum' => 'demo-cover-japanese-n5',
                'asset_type' => 'image',
                'title' => 'Japanese N5 cover',
                'metadata_json' => $this->json(['width' => 1280, 'height' => 720, 'alt' => 'Japanese N5 classroom']),
                'uploaded_by' => $users['teacher']->id,
            ],
            [
                'id' => $this->id('assignment_file'),
                'company_id' => $company->id,
                'disk' => 'local',
                'path' => 'lms/demo/submissions/hana-self-introduction.pdf',
                'original_name' => 'hana-self-introduction.pdf',
                'mime_type' => 'application/pdf',
                'size_bytes' => 98304,
                'checksum' => 'demo-submission-hana-introduction',
                'asset_type' => 'document',
                'title' => 'Hana self introduction',
                'metadata_json' => $this->json(['pages' => 1, 'language' => 'ja']),
                'uploaded_by' => $users['hana']->id,
            ],
        ]);
    }

    /**
     * @param  array<string, User>  $users
     */
    private function seedContent(Company $company, array $users): void
    {
        $this->upsert('lms_courses', [
            [
                'id' => $this->id('course_n5'),
                'company_id' => $company->id,
                'title' => 'Japanese N5 Foundation',
                'slug' => 'japanese-n5-foundation',
                'subtitle' => 'Hiragana, greetings, classroom phrases, and JLPT N5 basics.',
                'description' => 'Compact Japanese foundation course for first-time learners.',
                'cover_media_id' => $this->id('cover_n5'),
                'language' => 'ja',
                'difficulty' => 'beginner',
                'estimated_duration_minutes' => 480,
                'status' => 'published',
                'created_by' => $users['teacher']->id,
                'updated_by' => $users['teacher']->id,
                'published_at' => $this->at(-21),
                'archived_at' => null,
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('course_n4'),
                'company_id' => $company->id,
                'title' => 'Japanese N4 Bridge',
                'slug' => 'japanese-n4-bridge',
                'subtitle' => 'Draft follow-up course for learners after N5.',
                'description' => 'Draft course to cover non-published content states.',
                'cover_media_id' => null,
                'language' => 'ja',
                'difficulty' => 'elementary',
                'estimated_duration_minutes' => 720,
                'status' => 'draft',
                'created_by' => $users['teacher']->id,
                'updated_by' => $users['assistant']->id,
                'published_at' => null,
                'archived_at' => null,
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('course_n5_practice'),
                'company_id' => $company->id,
                'title' => 'Japanese N5 Practice Pack',
                'slug' => 'japanese-n5-practice-pack',
                'subtitle' => 'Short review routines for kana, greetings, and classroom phrases.',
                'description' => 'Supplemental N5 practice course for students who need extra repetition between core lessons.',
                'cover_media_id' => $this->id('cover_n5'),
                'language' => 'ja',
                'difficulty' => 'beginner',
                'estimated_duration_minutes' => 120,
                'status' => 'published',
                'created_by' => $users['teacher']->id,
                'updated_by' => $users['assistant']->id,
                'published_at' => $this->at(-10),
                'archived_at' => null,
                'deleted_at' => null,
            ],
        ]);

        $this->upsert('lms_course_modules', [
            [
                'id' => $this->id('module_intro'),
                'company_id' => $company->id,
                'course_id' => $this->id('course_n5'),
                'title' => 'Week 1: Greetings and Classroom Japanese',
                'description' => 'Start with aisatsu and basic classroom commands.',
                'display_order' => 1,
                'status' => 'published',
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('module_moji'),
                'company_id' => $company->id,
                'course_id' => $this->id('course_n5'),
                'title' => 'Week 2: Hiragana Basics',
                'description' => 'Recognize and write the first hiragana groups.',
                'display_order' => 2,
                'status' => 'published',
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('module_practice_review'),
                'company_id' => $company->id,
                'course_id' => $this->id('course_n5_practice'),
                'title' => 'Practice Set: Kana and Greetings',
                'description' => 'Quick repetition tasks for daily self-study.',
                'display_order' => 1,
                'status' => 'published',
                'deleted_at' => null,
            ],
        ]);

        $this->upsert('lms_lessons', [
            [
                'id' => $this->id('lesson_text'),
                'company_id' => $company->id,
                'course_id' => $this->id('course_n5'),
                'module_id' => $this->id('module_intro'),
                'title' => 'Aisatsu: Basic Greetings',
                'slug' => 'aisatsu-basic-greetings',
                'lesson_type' => 'text',
                'display_order' => 1,
                'estimated_duration_minutes' => 20,
                'is_free_preview' => true,
                'status' => 'published',
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('lesson_embed'),
                'company_id' => $company->id,
                'course_id' => $this->id('course_n5'),
                'module_id' => $this->id('module_intro'),
                'title' => 'Pronunciation Drill',
                'slug' => 'pronunciation-drill',
                'lesson_type' => 'embed',
                'display_order' => 2,
                'estimated_duration_minutes' => 15,
                'is_free_preview' => false,
                'status' => 'published',
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('lesson_flashcard'),
                'company_id' => $company->id,
                'course_id' => $this->id('course_n5'),
                'module_id' => $this->id('module_intro'),
                'title' => 'Greeting Flashcards',
                'slug' => 'greeting-flashcards',
                'lesson_type' => 'flashcard',
                'display_order' => 3,
                'estimated_duration_minutes' => 10,
                'is_free_preview' => false,
                'status' => 'published',
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('lesson_slideshow'),
                'company_id' => $company->id,
                'course_id' => $this->id('course_n5'),
                'module_id' => $this->id('module_moji'),
                'title' => 'Hiragana A Row',
                'slug' => 'hiragana-a-row',
                'lesson_type' => 'slideshow',
                'display_order' => 1,
                'estimated_duration_minutes' => 25,
                'is_free_preview' => false,
                'status' => 'published',
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('lesson_quiz'),
                'company_id' => $company->id,
                'course_id' => $this->id('course_n5'),
                'module_id' => $this->id('module_moji'),
                'title' => 'Week 1 Checkpoint',
                'slug' => 'week-1-checkpoint',
                'lesson_type' => 'quiz',
                'display_order' => 2,
                'estimated_duration_minutes' => 20,
                'is_free_preview' => false,
                'status' => 'published',
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('lesson_practice_routine'),
                'company_id' => $company->id,
                'course_id' => $this->id('course_n5_practice'),
                'module_id' => $this->id('module_practice_review'),
                'title' => 'Daily Review Routine',
                'slug' => 'daily-review-routine',
                'lesson_type' => 'text',
                'display_order' => 1,
                'estimated_duration_minutes' => 15,
                'is_free_preview' => false,
                'status' => 'published',
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('lesson_practice_flashcards'),
                'company_id' => $company->id,
                'course_id' => $this->id('course_n5_practice'),
                'module_id' => $this->id('module_practice_review'),
                'title' => 'Kana Quick Recall',
                'slug' => 'kana-quick-recall',
                'lesson_type' => 'flashcard',
                'display_order' => 2,
                'estimated_duration_minutes' => 10,
                'is_free_preview' => false,
                'status' => 'published',
                'deleted_at' => null,
            ],
        ]);

        $this->upsert('lms_course_revisions', [
            [
                'id' => $this->id('revision_n5'),
                'company_id' => $company->id,
                'course_id' => $this->id('course_n5'),
                'revision_no' => 1,
                'title' => 'Japanese N5 Foundation v1',
                'snapshot_json' => $this->json(['modules' => 2, 'lessons' => 5, 'published_by' => 'sato.sensei@example.com']),
                'published_by' => $users['teacher']->id,
                'published_at' => $this->at(-20),
                'status' => 'active',
            ],
            [
                'id' => $this->id('revision_n5_practice'),
                'company_id' => $company->id,
                'course_id' => $this->id('course_n5_practice'),
                'revision_no' => 1,
                'title' => 'Japanese N5 Practice Pack v1',
                'snapshot_json' => $this->json(['modules' => 1, 'lessons' => 2, 'published_by' => 'sato.sensei@example.com']),
                'published_by' => $users['teacher']->id,
                'published_at' => $this->at(-9),
                'status' => 'active',
            ],
        ]);

        $this->upsert('lms_lesson_texts', [
            [
                'id' => $this->id('lesson_text'),
                'company_id' => $company->id,
                'lesson_id' => $this->id('lesson_text'),
                'body_md' => "# Aisatsu\n\nPractice: おはようございます, こんにちは, こんばんは.\n\nUse polite greetings in class.",
            ],
            [
                'id' => $this->id('lesson_practice_routine'),
                'company_id' => $company->id,
                'lesson_id' => $this->id('lesson_practice_routine'),
                'body_md' => "# Daily Review Routine\n\n1. Read five hiragana aloud.\n2. Say three greetings from memory.\n3. Write one classroom phrase before the next lesson.",
            ],
        ]);

        $this->upsert('lms_lesson_embeds', [[
            'id' => $this->id('lesson_embed'),
            'company_id' => $company->id,
            'lesson_id' => $this->id('lesson_embed'),
            'embed_type' => 'video',
            'embed_url' => 'https://example.com/lms/japanese/pronunciation-drill',
            'title' => 'Pronunciation drill video',
            'metadata_json' => $this->json(['duration_seconds' => 720, 'provider' => 'demo']),
        ]]);

        $greetingCards = [
            ['id' => $this->id('deck_greeting_card_1'), 'front' => 'おはようございます', 'back' => 'Good morning', 'hint' => null, 'media' => [], 'display_order' => 0],
            ['id' => $this->id('deck_greeting_card_2'), 'front' => 'ありがとうございます', 'back' => 'Thank you', 'hint' => null, 'media' => [], 'display_order' => 1],
        ];
        $practiceCards = [
            ['id' => $this->id('deck_practice_card_1'), 'front' => 'あ', 'back' => 'a', 'hint' => null, 'media' => [], 'display_order' => 0],
            ['id' => $this->id('deck_practice_card_2'), 'front' => 'い', 'back' => 'i', 'hint' => null, 'media' => [], 'display_order' => 1],
            ['id' => $this->id('deck_practice_card_3'), 'front' => 'う', 'back' => 'u', 'hint' => null, 'media' => [], 'display_order' => 2],
        ];
        $greetingSnapshot = [
            'deck' => ['id' => $this->id('deck_greeting'), 'title' => 'Greeting flashcards', 'slug' => 'greeting-flashcards-deck', 'description' => 'Basic greeting flashcards.', 'language' => 'ja', 'visibility' => 'company'],
            'cards' => $greetingCards,
        ];
        $practiceSnapshot = [
            'deck' => ['id' => $this->id('deck_practice_flashcards'), 'title' => 'N5 kana flashcards', 'slug' => 'n5-kana-flashcards-deck', 'description' => 'Kana practice flashcards.', 'language' => 'ja', 'visibility' => 'company'],
            'cards' => $practiceCards,
        ];

        $this->upsert('lms_flashcard_decks', [
            [
                'id' => $this->id('deck_greeting'),
                'company_id' => $company->id,
                'title' => 'Greeting flashcards',
                'slug' => 'greeting-flashcards-deck',
                'description' => 'Basic greeting flashcards.',
                'language' => 'ja',
                'status' => 'published',
                'visibility' => 'company',
                'created_by' => $users['teacher']->id,
                'published_at' => $this->at(-10),
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('deck_practice_flashcards'),
                'company_id' => $company->id,
                'title' => 'N5 kana flashcards',
                'slug' => 'n5-kana-flashcards-deck',
                'description' => 'Kana practice flashcards.',
                'language' => 'ja',
                'status' => 'published',
                'visibility' => 'company',
                'created_by' => $users['teacher']->id,
                'published_at' => $this->at(-10),
                'deleted_at' => null,
            ],
        ]);
        $this->upsert('lms_flashcard_cards', [
            ...array_map(fn (array $card): array => ['id' => $card['id'], 'company_id' => $company->id, 'deck_id' => $this->id('deck_greeting'), 'front_md' => $card['front'], 'back_md' => $card['back'], 'hint_md' => null, 'media_json' => $this->json([]), 'display_order' => $card['display_order']], $greetingCards),
            ...array_map(fn (array $card): array => ['id' => $card['id'], 'company_id' => $company->id, 'deck_id' => $this->id('deck_practice_flashcards'), 'front_md' => $card['front'], 'back_md' => $card['back'], 'hint_md' => null, 'media_json' => $this->json([]), 'display_order' => $card['display_order']], $practiceCards),
        ]);
        $this->upsert('lms_flashcard_deck_versions', [
            ['id' => $this->id('deck_greeting_v1'), 'company_id' => $company->id, 'deck_id' => $this->id('deck_greeting'), 'version_no' => 1, 'snapshot_json' => $this->json($greetingSnapshot), 'created_by' => $users['teacher']->id, 'created_at' => $this->at(-10)],
            ['id' => $this->id('deck_practice_flashcards_v1'), 'company_id' => $company->id, 'deck_id' => $this->id('deck_practice_flashcards'), 'version_no' => 1, 'snapshot_json' => $this->json($practiceSnapshot), 'created_by' => $users['teacher']->id, 'created_at' => $this->at(-10)],
        ], timestamps: false);

        $this->upsert('lms_lesson_flashcard_bindings', [
            [
                'id' => $this->id('lesson_flashcard'),
                'company_id' => $company->id,
                'lesson_id' => $this->id('lesson_flashcard'),
                'flashcard_deck_id' => $this->id('deck_greeting'),
                'flashcard_deck_version_id' => $this->id('deck_greeting_v1'),
                'flashcard_snapshot_json' => $this->json($greetingSnapshot),
            ],
            [
                'id' => $this->id('lesson_practice_flashcards'),
                'company_id' => $company->id,
                'lesson_id' => $this->id('lesson_practice_flashcards'),
                'flashcard_deck_id' => $this->id('deck_practice_flashcards'),
                'flashcard_deck_version_id' => $this->id('deck_practice_flashcards_v1'),
                'flashcard_snapshot_json' => $this->json($practiceSnapshot),
            ],
        ]);

        $this->upsert('lms_lesson_slideshow_bindings', [[
            'id' => $this->id('lesson_slideshow'),
            'company_id' => $company->id,
            'lesson_id' => $this->id('lesson_slideshow'),
            'slides_json' => $this->json([
                ['title' => 'あ', 'body' => 'Pronounced a'],
                ['title' => 'い', 'body' => 'Pronounced i'],
                ['title' => 'う', 'body' => 'Pronounced u'],
            ]),
        ]]);

        $this->upsert('lms_media_attachments', [[
            'id' => $this->id('attachment_cover'),
            'company_id' => $company->id,
            'media_asset_id' => $this->id('cover_n5'),
            'attachable_type' => 'lms_course',
            'attachable_id' => $this->id('course_n5'),
            'purpose' => 'cover',
            'display_order' => 1,
        ]]);
    }

    /**
     * @param  array<string, User>  $users
     */
    private function seedAssessments(Company $company, array $users): void
    {
        $checkpointQuizSnapshot = $this->checkpointQuizSnapshot();

        $this->upsert('lms_question_bank_questions', [
            [
                'id' => $this->id('question_greeting'),
                'company_id' => $company->id,
                'subject_id' => $this->id('subject_japanese'),
                'level_id' => $this->id('level_n5'),
                'topic_id' => $this->id('topic_greeting'),
                'question_type' => 'single_choice',
                'prompt_md' => 'Which phrase means "Good morning" in Japanese?',
                'choices_json' => $this->json([
                    ['key' => 'a', 'text' => 'おはようございます'],
                    ['key' => 'b', 'text' => 'こんばんは'],
                    ['key' => 'c', 'text' => 'さようなら'],
                ]),
                'correct_answer_json' => $this->json(['key' => 'a']),
                'explanation_md' => 'おはようございます is the polite morning greeting.',
                'points' => 1,
                'difficulty' => 'easy',
                'status' => 'published',
                'visibility' => 'company',
                'created_by' => $users['teacher']->id,
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('question_hiragana'),
                'company_id' => $company->id,
                'subject_id' => $this->id('subject_japanese'),
                'level_id' => $this->id('level_n5'),
                'topic_id' => $this->id('topic_hiragana'),
                'question_type' => 'short_answer',
                'prompt_md' => 'Write the romaji reading for あ.',
                'choices_json' => null,
                'correct_answer_json' => $this->json(['accepted' => ['a']]),
                'explanation_md' => 'あ is read as "a".',
                'points' => 1,
                'difficulty' => 'easy',
                'status' => 'published',
                'visibility' => 'company',
                'created_by' => $users['teacher']->id,
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('question_particles'),
                'company_id' => $company->id,
                'subject_id' => $this->id('subject_japanese'),
                'level_id' => $this->id('level_n5'),
                'topic_id' => $this->id('topic_greeting'),
                'question_type' => 'multiple_choice',
                'prompt_md' => 'Select the Japanese particles used in beginner self-introductions.',
                'choices_json' => $this->json([
                    ['key' => 'a', 'text' => 'は'],
                    ['key' => 'b', 'text' => 'です'],
                    ['key' => 'c', 'text' => 'を'],
                    ['key' => 'd', 'text' => 'xyz'],
                ]),
                'correct_answer_json' => $this->json(['keys' => ['a', 'c']]),
                'explanation_md' => 'は and を are particles; です is a copula.',
                'points' => 2,
                'difficulty' => 'easy',
                'status' => 'published',
                'visibility' => 'company',
                'created_by' => $users['teacher']->id,
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('question_true_false'),
                'company_id' => $company->id,
                'subject_id' => $this->id('subject_japanese'),
                'level_id' => $this->id('level_n5'),
                'topic_id' => $this->id('topic_hiragana'),
                'question_type' => 'true_false',
                'prompt_md' => 'The hiragana character い is read as "i".',
                'choices_json' => $this->json([['key' => 'true', 'text' => 'True'], ['key' => 'false', 'text' => 'False']]),
                'correct_answer_json' => $this->json(['value' => true]),
                'explanation_md' => 'い is read as i.',
                'points' => 1,
                'difficulty' => 'easy',
                'status' => 'published',
                'visibility' => 'company',
                'created_by' => $users['teacher']->id,
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('question_essay'),
                'company_id' => $company->id,
                'subject_id' => $this->id('subject_japanese'),
                'level_id' => $this->id('level_n5'),
                'topic_id' => $this->id('topic_greeting'),
                'question_type' => 'essay',
                'prompt_md' => 'Write a short self-introduction using at least two Japanese greetings.',
                'choices_json' => null,
                'correct_answer_json' => null,
                'answer_schema_json' => $this->json(['min_words' => 20, 'rubric' => ['greetings', 'clarity']]),
                'explanation_md' => 'Manual review checks greeting usage and clarity.',
                'points' => 5,
                'difficulty' => 'medium',
                'grading_method' => 'manual',
                'status' => 'published',
                'visibility' => 'company',
                'created_by' => $users['teacher']->id,
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('question_fill_blank'),
                'company_id' => $company->id,
                'subject_id' => $this->id('subject_japanese'),
                'level_id' => $this->id('level_n5'),
                'topic_id' => $this->id('topic_greeting'),
                'question_type' => 'fill_blank',
                'prompt_md' => 'Fill in the blank: おはよう____。',
                'choices_json' => null,
                'correct_answer_json' => $this->json(['accepted' => ['ございます']]),
                'answer_schema_json' => $this->json(['blank_count' => 1, 'case_sensitive' => true]),
                'explanation_md' => 'The polite morning greeting is おはようございます。',
                'points' => 1,
                'difficulty' => 'easy',
                'status' => 'published',
                'visibility' => 'company',
                'created_by' => $users['teacher']->id,
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('question_matching'),
                'company_id' => $company->id,
                'subject_id' => $this->id('subject_japanese'),
                'level_id' => $this->id('level_n5'),
                'topic_id' => $this->id('topic_greeting'),
                'question_type' => 'matching',
                'prompt_md' => 'Match each Japanese greeting with its meaning.',
                'choices_json' => $this->json([
                    'left' => [['key' => 'ohayou', 'text' => 'おはようございます'], ['key' => 'konbanwa', 'text' => 'こんばんは']],
                    'right' => [['key' => 'morning', 'text' => 'Good morning'], ['key' => 'evening', 'text' => 'Good evening']],
                ]),
                'correct_answer_json' => $this->json(['pairs' => [['ohayou', 'morning'], ['konbanwa', 'evening']]]),
                'explanation_md' => 'These are common time-based greetings.',
                'points' => 2,
                'difficulty' => 'easy',
                'status' => 'published',
                'visibility' => 'company',
                'created_by' => $users['teacher']->id,
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('question_ordering'),
                'company_id' => $company->id,
                'subject_id' => $this->id('subject_japanese'),
                'level_id' => $this->id('level_n5'),
                'topic_id' => $this->id('topic_hiragana'),
                'question_type' => 'ordering',
                'prompt_md' => 'Order the first five Japanese vowels in gojuon order.',
                'choices_json' => $this->json([
                    ['key' => 'a', 'text' => 'あ'],
                    ['key' => 'i', 'text' => 'い'],
                    ['key' => 'u', 'text' => 'う'],
                    ['key' => 'e', 'text' => 'え'],
                    ['key' => 'o', 'text' => 'お'],
                ]),
                'correct_answer_json' => $this->json(['order' => ['a', 'i', 'u', 'e', 'o']]),
                'explanation_md' => 'The vowel order is あ, い, う, え, お.',
                'points' => 2,
                'difficulty' => 'easy',
                'status' => 'published',
                'visibility' => 'company',
                'created_by' => $users['teacher']->id,
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('question_numeric'),
                'company_id' => $company->id,
                'subject_id' => $this->id('subject_japanese'),
                'level_id' => $this->id('level_n5'),
                'topic_id' => $this->id('topic_hiragana'),
                'question_type' => 'numeric',
                'prompt_md' => 'How many basic vowel hiragana are in the first gojuon row?',
                'choices_json' => null,
                'correct_answer_json' => $this->json(['value' => 5, 'tolerance' => 0]),
                'explanation_md' => 'The first row has five vowels.',
                'points' => 1,
                'difficulty' => 'easy',
                'status' => 'published',
                'visibility' => 'company',
                'created_by' => $users['teacher']->id,
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('question_listening'),
                'company_id' => $company->id,
                'subject_id' => $this->id('subject_japanese'),
                'level_id' => $this->id('level_n5'),
                'topic_id' => $this->id('topic_greeting'),
                'question_type' => 'listening',
                'prompt_md' => 'Listen to the greeting and choose the matching phrase.',
                'stimulus_json' => $this->json(['media_type' => 'audio', 'path' => 'demo/audio/ohayou-gozaimasu.mp3', 'transcript' => 'おはようございます']),
                'choices_json' => $this->json([
                    ['key' => 'a', 'text' => 'おはようございます'],
                    ['key' => 'b', 'text' => 'おやすみなさい'],
                ]),
                'correct_answer_json' => $this->json(['key' => 'a']),
                'explanation_md' => 'The audio says おはようございます.',
                'points' => 1,
                'difficulty' => 'medium',
                'status' => 'published',
                'visibility' => 'company',
                'created_by' => $users['teacher']->id,
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('question_audio_response'),
                'company_id' => $company->id,
                'subject_id' => $this->id('subject_japanese'),
                'level_id' => $this->id('level_n5'),
                'topic_id' => $this->id('topic_greeting'),
                'question_type' => 'audio_response',
                'prompt_md' => 'Record yourself saying おはようございます.',
                'choices_json' => null,
                'correct_answer_json' => null,
                'answer_schema_json' => $this->json(['max_seconds' => 30, 'accepted_mime_types' => ['audio/mpeg', 'audio/wav']]),
                'explanation_md' => 'Manual review checks pronunciation and fluency.',
                'points' => 3,
                'difficulty' => 'medium',
                'grading_method' => 'manual',
                'status' => 'published',
                'visibility' => 'company',
                'created_by' => $users['teacher']->id,
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('question_file_upload'),
                'company_id' => $company->id,
                'subject_id' => $this->id('subject_japanese'),
                'level_id' => $this->id('level_n5'),
                'topic_id' => $this->id('topic_hiragana'),
                'question_type' => 'file_upload',
                'prompt_md' => 'Upload a handwritten hiragana practice sheet.',
                'choices_json' => null,
                'correct_answer_json' => null,
                'answer_schema_json' => $this->json(['max_files' => 1, 'accepted_mime_types' => ['image/png', 'image/jpeg', 'application/pdf']]),
                'explanation_md' => 'Manual review checks stroke shape and completeness.',
                'points' => 5,
                'difficulty' => 'medium',
                'grading_method' => 'manual',
                'status' => 'published',
                'visibility' => 'company',
                'created_by' => $users['teacher']->id,
                'deleted_at' => null,
            ],
        ]);

        $this->upsert('lms_question_versions', [
            [
                'id' => $this->id('question_version_greeting'),
                'company_id' => $company->id,
                'question_id' => $this->id('question_greeting'),
                'version_no' => 1,
                'snapshot_json' => $this->json(['prompt' => 'Which phrase means Good morning?', 'answer' => 'a']),
                'created_by' => $users['teacher']->id,
                'created_at' => $this->at(-18),
            ],
            [
                'id' => $this->id('question_version_hiragana'),
                'company_id' => $company->id,
                'question_id' => $this->id('question_hiragana'),
                'version_no' => 1,
                'snapshot_json' => $this->json(['prompt' => 'Write the romaji reading for あ.', 'answer' => 'a']),
                'created_by' => $users['teacher']->id,
                'created_at' => $this->at(-18),
            ],
            [
                'id' => $this->id('question_version_particles'),
                'company_id' => $company->id,
                'question_id' => $this->id('question_particles'),
                'version_no' => 1,
                'snapshot_json' => $this->json(['prompt' => 'Select Japanese particles.', 'answer' => ['は', 'を']]),
                'created_by' => $users['teacher']->id,
                'created_at' => $this->at(-18),
            ],
            [
                'id' => $this->id('question_version_true_false'),
                'company_id' => $company->id,
                'question_id' => $this->id('question_true_false'),
                'version_no' => 1,
                'snapshot_json' => $this->json(['prompt' => 'い is read as i.', 'answer' => true]),
                'created_by' => $users['teacher']->id,
                'created_at' => $this->at(-18),
            ],
            [
                'id' => $this->id('question_version_essay'),
                'company_id' => $company->id,
                'question_id' => $this->id('question_essay'),
                'version_no' => 1,
                'snapshot_json' => $this->json(['prompt' => 'Write a short self-introduction.', 'grading_method' => 'manual']),
                'created_by' => $users['teacher']->id,
                'created_at' => $this->at(-18),
            ],
            [
                'id' => $this->id('question_version_fill_blank'),
                'company_id' => $company->id,
                'question_id' => $this->id('question_fill_blank'),
                'version_no' => 1,
                'snapshot_json' => $this->json(['prompt' => 'Fill in おはよう____。', 'answer' => 'ございます']),
                'created_by' => $users['teacher']->id,
                'created_at' => $this->at(-18),
            ],
            [
                'id' => $this->id('question_version_matching'),
                'company_id' => $company->id,
                'question_id' => $this->id('question_matching'),
                'version_no' => 1,
                'snapshot_json' => $this->json(['prompt' => 'Match greetings.', 'pairs' => 2]),
                'created_by' => $users['teacher']->id,
                'created_at' => $this->at(-18),
            ],
            [
                'id' => $this->id('question_version_ordering'),
                'company_id' => $company->id,
                'question_id' => $this->id('question_ordering'),
                'version_no' => 1,
                'snapshot_json' => $this->json(['prompt' => 'Order vowel hiragana.', 'answer' => ['あ', 'い', 'う', 'え', 'お']]),
                'created_by' => $users['teacher']->id,
                'created_at' => $this->at(-18),
            ],
            [
                'id' => $this->id('question_version_numeric'),
                'company_id' => $company->id,
                'question_id' => $this->id('question_numeric'),
                'version_no' => 1,
                'snapshot_json' => $this->json(['prompt' => 'How many vowel hiragana?', 'answer' => 5]),
                'created_by' => $users['teacher']->id,
                'created_at' => $this->at(-18),
            ],
            [
                'id' => $this->id('question_version_listening'),
                'company_id' => $company->id,
                'question_id' => $this->id('question_listening'),
                'version_no' => 1,
                'snapshot_json' => $this->json(['prompt' => 'Listen and choose phrase.', 'media_type' => 'audio']),
                'created_by' => $users['teacher']->id,
                'created_at' => $this->at(-18),
            ],
            [
                'id' => $this->id('question_version_audio_response'),
                'company_id' => $company->id,
                'question_id' => $this->id('question_audio_response'),
                'version_no' => 1,
                'snapshot_json' => $this->json(['prompt' => 'Record おはようございます.', 'grading_method' => 'manual']),
                'created_by' => $users['teacher']->id,
                'created_at' => $this->at(-18),
            ],
            [
                'id' => $this->id('question_version_file_upload'),
                'company_id' => $company->id,
                'question_id' => $this->id('question_file_upload'),
                'version_no' => 1,
                'snapshot_json' => $this->json(['prompt' => 'Upload hiragana practice sheet.', 'grading_method' => 'manual']),
                'created_by' => $users['teacher']->id,
                'created_at' => $this->at(-18),
            ],
        ], timestamps: false);

        $this->upsert('lms_quizzes', [
            [
                'id' => $this->id('quiz_checkpoint'),
                'company_id' => $company->id,
                'title' => 'Japanese N5 Week 1 Checkpoint',
                'description' => 'Short checkpoint for greetings and hiragana.',
                'quiz_type' => 'checkpoint',
                'status' => 'published',
                'visibility' => 'company',
                'created_by' => $users['teacher']->id,
                'published_at' => $this->at(-17),
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('quiz_practice'),
                'company_id' => $company->id,
                'title' => 'Japanese N5 Practice Drill',
                'description' => 'Low-stakes practice with immediate review.',
                'quiz_type' => 'practice',
                'status' => 'published',
                'visibility' => 'company',
                'created_by' => $users['teacher']->id,
                'published_at' => $this->at(-16),
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('quiz_graded'),
                'company_id' => $company->id,
                'title' => 'Japanese N5 Graded Vocabulary Quiz',
                'description' => 'Graded quiz with a pass score.',
                'quiz_type' => 'graded_quiz',
                'status' => 'published',
                'visibility' => 'company',
                'created_by' => $users['teacher']->id,
                'published_at' => $this->at(-16),
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('quiz_exam'),
                'company_id' => $company->id,
                'title' => 'Japanese N5 Mock Exam',
                'description' => 'Timed exam with delayed result release.',
                'quiz_type' => 'exam',
                'status' => 'draft',
                'visibility' => 'private',
                'created_by' => $users['teacher']->id,
                'published_at' => null,
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('quiz_placement'),
                'company_id' => $company->id,
                'title' => 'Japanese Placement Check',
                'description' => 'Placement quiz for incoming learners.',
                'quiz_type' => 'placement_test',
                'status' => 'draft',
                'visibility' => 'company',
                'created_by' => $users['teacher']->id,
                'published_at' => null,
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('quiz_survey'),
                'company_id' => $company->id,
                'title' => 'Japanese Learning Preference Survey',
                'description' => 'Survey style quiz for learner preference collection.',
                'quiz_type' => 'survey',
                'status' => 'published',
                'visibility' => 'company',
                'created_by' => $users['teacher']->id,
                'published_at' => $this->at(-15),
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('quiz_homework'),
                'company_id' => $company->id,
                'title' => 'Japanese N5 Homework Quiz',
                'description' => 'Homework quiz with mixed manual and automatic grading.',
                'quiz_type' => 'homework',
                'status' => 'published',
                'visibility' => 'company',
                'created_by' => $users['teacher']->id,
                'published_at' => $this->at(-15),
                'deleted_at' => null,
            ],
        ]);

        $this->upsert('lms_quiz_versions', [[
            'id' => $this->id('quiz_version_checkpoint'),
            'company_id' => $company->id,
            'quiz_id' => $this->id('quiz_checkpoint'),
            'version_no' => 1,
            'snapshot_json' => $this->json($checkpointQuizSnapshot),
            'created_by' => $users['teacher']->id,
            'created_at' => $this->at(-17),
        ]], timestamps: false);

        $this->upsert('lms_quiz_sections', [[
            'id' => $this->id('quiz_section_vocab'),
            'company_id' => $company->id,
            'quiz_id' => $this->id('quiz_checkpoint'),
            'title' => 'Vocabulary and Kana',
            'display_order' => 1,
        ]]);

        $this->upsert('lms_quiz_settings', [
            [
                'id' => $this->id('quiz_setting_checkpoint'),
                'company_id' => $company->id,
                'quiz_id' => $this->id('quiz_checkpoint'),
                'time_limit_minutes' => 15,
                'attempt_limit' => 2,
                'available_from' => $this->at(-14),
                'available_until' => $this->at(30),
                'shuffle_questions' => true,
                'shuffle_choices' => true,
                'randomize_sections' => false,
                'pass_score' => 1.5,
                'grading_mode' => 'auto',
                'question_selection_mode' => 'hybrid',
                'question_count' => 4,
                'show_result_policy' => 'after_submit',
                'review_policy_json' => $this->json(['show_correct_answers' => true, 'show_explanations' => true]),
            ],
            [
                'id' => $this->id('quiz_setting_practice'),
                'company_id' => $company->id,
                'quiz_id' => $this->id('quiz_practice'),
                'time_limit_minutes' => null,
                'attempt_limit' => null,
                'available_from' => null,
                'available_until' => null,
                'shuffle_questions' => true,
                'shuffle_choices' => true,
                'randomize_sections' => false,
                'pass_score' => null,
                'grading_mode' => 'auto',
                'question_selection_mode' => 'random_pool',
                'question_count' => 5,
                'show_result_policy' => 'after_submit',
                'review_policy_json' => $this->json(['show_correct_answers' => true, 'allow_retry' => true]),
            ],
            [
                'id' => $this->id('quiz_setting_graded'),
                'company_id' => $company->id,
                'quiz_id' => $this->id('quiz_graded'),
                'time_limit_minutes' => 20,
                'attempt_limit' => 2,
                'available_from' => $this->at(-10),
                'available_until' => $this->at(20),
                'shuffle_questions' => true,
                'shuffle_choices' => true,
                'randomize_sections' => false,
                'pass_score' => 7,
                'grading_mode' => 'auto',
                'question_selection_mode' => 'fixed',
                'question_count' => null,
                'show_result_policy' => 'after_close',
                'review_policy_json' => $this->json(['show_correct_answers' => false, 'show_score' => true]),
            ],
            [
                'id' => $this->id('quiz_setting_exam'),
                'company_id' => $company->id,
                'quiz_id' => $this->id('quiz_exam'),
                'time_limit_minutes' => 60,
                'attempt_limit' => 1,
                'available_from' => $this->at(10),
                'available_until' => $this->at(11),
                'shuffle_questions' => true,
                'shuffle_choices' => true,
                'randomize_sections' => true,
                'pass_score' => 60,
                'grading_mode' => 'mixed',
                'question_selection_mode' => 'hybrid',
                'question_count' => 30,
                'show_result_policy' => 'manual_release',
                'review_policy_json' => $this->json(['show_correct_answers' => false, 'show_explanations' => false]),
            ],
            [
                'id' => $this->id('quiz_setting_placement'),
                'company_id' => $company->id,
                'quiz_id' => $this->id('quiz_placement'),
                'time_limit_minutes' => 45,
                'attempt_limit' => 1,
                'available_from' => null,
                'available_until' => null,
                'shuffle_questions' => true,
                'shuffle_choices' => true,
                'randomize_sections' => true,
                'pass_score' => null,
                'grading_mode' => 'auto',
                'question_selection_mode' => 'random_pool',
                'question_count' => 20,
                'show_result_policy' => 'manual_release',
                'review_policy_json' => $this->json(['show_level_recommendation' => true]),
            ],
            [
                'id' => $this->id('quiz_setting_survey'),
                'company_id' => $company->id,
                'quiz_id' => $this->id('quiz_survey'),
                'time_limit_minutes' => null,
                'attempt_limit' => 1,
                'available_from' => null,
                'available_until' => null,
                'shuffle_questions' => false,
                'shuffle_choices' => false,
                'randomize_sections' => false,
                'pass_score' => null,
                'grading_mode' => 'manual',
                'question_selection_mode' => 'fixed',
                'question_count' => null,
                'show_result_policy' => 'never',
                'review_policy_json' => $this->json(['anonymous_allowed' => false]),
            ],
            [
                'id' => $this->id('quiz_setting_homework'),
                'company_id' => $company->id,
                'quiz_id' => $this->id('quiz_homework'),
                'time_limit_minutes' => null,
                'attempt_limit' => 3,
                'available_from' => $this->at(-7),
                'available_until' => $this->at(14),
                'shuffle_questions' => false,
                'shuffle_choices' => true,
                'randomize_sections' => false,
                'pass_score' => 8,
                'grading_mode' => 'mixed',
                'question_selection_mode' => 'fixed',
                'question_count' => null,
                'show_result_policy' => 'after_submit',
                'review_policy_json' => $this->json(['show_teacher_feedback' => true]),
            ],
        ]);

        $this->upsert('lms_quiz_question_items', [
            [
                'id' => $this->id('quiz_item_greeting'),
                'company_id' => $company->id,
                'quiz_id' => $this->id('quiz_checkpoint'),
                'section_id' => $this->id('quiz_section_vocab'),
                'item_type' => 'fixed_question',
                'question_id' => $this->id('question_greeting'),
                'question_version_id' => $this->id('question_version_greeting'),
                'pool_filter_json' => null,
                'draw_count' => null,
                'display_order' => 1,
                'points' => 1,
                'is_required' => true,
                'settings_json' => $this->json(['randomize_choices' => true]),
            ],
            [
                'id' => $this->id('quiz_item_hiragana'),
                'company_id' => $company->id,
                'quiz_id' => $this->id('quiz_checkpoint'),
                'section_id' => $this->id('quiz_section_vocab'),
                'item_type' => 'fixed_question',
                'question_id' => $this->id('question_hiragana'),
                'question_version_id' => $this->id('question_version_hiragana'),
                'pool_filter_json' => null,
                'draw_count' => null,
                'display_order' => 2,
                'points' => 1,
                'is_required' => true,
                'settings_json' => $this->json(['case_sensitive' => false]),
            ],
            [
                'id' => $this->id('quiz_item_pool'),
                'company_id' => $company->id,
                'quiz_id' => $this->id('quiz_checkpoint'),
                'section_id' => $this->id('quiz_section_vocab'),
                'item_type' => 'question_pool',
                'question_id' => null,
                'question_version_id' => null,
                'pool_filter_json' => $this->json([
                    'subject_id' => $this->id('subject_japanese'),
                    'level_id' => $this->id('level_n5'),
                    'topic_ids' => [$this->id('topic_greeting'), $this->id('topic_hiragana')],
                    'question_types' => ['multiple_choice', 'true_false', 'fill_blank', 'matching', 'ordering', 'numeric', 'listening'],
                ]),
                'draw_count' => 2,
                'display_order' => 3,
                'points' => 1,
                'is_required' => true,
                'settings_json' => $this->json(['selection_strategy' => 'random_without_replacement']),
            ],
        ]);

        $this->upsert('lms_lesson_quiz_bindings', [[
            'id' => $this->id('lesson_quiz_binding'),
            'company_id' => $company->id,
            'lesson_id' => $this->id('lesson_quiz'),
            'quiz_id' => $this->id('quiz_checkpoint'),
            'quiz_version_id' => $this->id('quiz_version_checkpoint'),
            'quiz_snapshot_json' => $this->json($checkpointQuizSnapshot),
        ]]);
    }

    /**
     * @param  array<string, User>  $users
     */
    private function seedClassrooms(Company $company, array $users): void
    {
        $this->upsert('lms_classrooms', [
            [
                'id' => $this->id('class_morning'),
                'company_id' => $company->id,
                'name' => 'Japanese N5 Morning Cohort',
                'code' => 'JPN-N5-MORNING',
                'description' => 'Small live class for beginner Japanese learners.',
                'status' => 'active',
                'starts_at' => $this->at(-14),
                'ends_at' => $this->at(60),
                'created_by' => $users['teacher']->id,
                'updated_by' => $users['teacher']->id,
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('class_archived'),
                'company_id' => $company->id,
                'name' => 'Japanese N5 Evening Cohort',
                'code' => 'JPN-N5-EVENING-ARCHIVED',
                'description' => 'Archived class for closed-state screens.',
                'status' => 'archived',
                'starts_at' => $this->at(-120),
                'ends_at' => $this->at(-40),
                'created_by' => $users['teacher']->id,
                'updated_by' => $users['teacher']->id,
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('class_intensive'),
                'company_id' => $company->id,
                'name' => 'Japanese N5 Intensive Lab',
                'code' => 'JPN-N5-LAB',
                'description' => 'Practice lab with classmates, assignments, and feedback for learner UI testing.',
                'status' => 'active',
                'starts_at' => $this->at(-5),
                'ends_at' => $this->at(45),
                'created_by' => $users['teacher']->id,
                'updated_by' => $users['assistant']->id,
                'deleted_at' => null,
            ],
        ]);

        $this->upsert('lms_classroom_members', [
            [
                'id' => $this->id('member_teacher'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_morning'),
                'user_id' => $users['teacher']->id,
                'position_code' => 'teacher',
                'status' => 'active',
                'source' => 'manual',
                'invited_by' => null,
                'joined_at' => $this->at(-14),
                'left_at' => null,
            ],
            [
                'id' => $this->id('member_assistant'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_morning'),
                'user_id' => $users['assistant']->id,
                'position_code' => 'assistant_teacher',
                'status' => 'active',
                'source' => 'manual',
                'invited_by' => $users['teacher']->id,
                'joined_at' => $this->at(-13),
                'left_at' => null,
            ],
            [
                'id' => $this->id('member_supervisor'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_morning'),
                'user_id' => $users['supervisor']->id,
                'position_code' => 'supervisor',
                'status' => 'active',
                'source' => 'manual',
                'invited_by' => $users['teacher']->id,
                'joined_at' => $this->at(-13),
                'left_at' => null,
            ],
            [
                'id' => $this->id('member_monitor'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_morning'),
                'user_id' => $users['monitor']->id,
                'position_code' => 'class_monitor',
                'status' => 'active',
                'source' => 'manual',
                'invited_by' => $users['teacher']->id,
                'joined_at' => $this->at(-13),
                'left_at' => null,
            ],
            [
                'id' => $this->id('member_observer'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_morning'),
                'user_id' => $users['observer']->id,
                'position_code' => 'observer',
                'status' => 'active',
                'source' => 'manual',
                'invited_by' => $users['teacher']->id,
                'joined_at' => $this->at(-13),
                'left_at' => null,
            ],
            [
                'id' => $this->id('member_hana'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_morning'),
                'user_id' => $users['hana']->id,
                'position_code' => 'student',
                'status' => 'active',
                'source' => 'invitation',
                'invited_by' => $users['teacher']->id,
                'joined_at' => $this->at(-12),
                'left_at' => null,
            ],
            [
                'id' => $this->id('member_minh'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_morning'),
                'user_id' => $users['minh']->id,
                'position_code' => 'student',
                'status' => 'active',
                'source' => 'manual',
                'invited_by' => $users['assistant']->id,
                'joined_at' => $this->at(-11),
                'left_at' => null,
            ],
            [
                'id' => $this->id('member_an'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_morning'),
                'user_id' => $users['an']->id,
                'position_code' => 'student',
                'status' => 'active',
                'source' => 'manual',
                'invited_by' => $users['teacher']->id,
                'joined_at' => $this->at(-10),
                'left_at' => null,
            ],
            [
                'id' => $this->id('member_admin_morning'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_morning'),
                'user_id' => $users['admin']->id,
                'position_code' => 'student',
                'status' => 'active',
                'source' => 'manual',
                'invited_by' => $users['teacher']->id,
                'joined_at' => $this->at(-9),
                'left_at' => null,
            ],
            [
                'id' => $this->id('member_teacher_intensive'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_intensive'),
                'user_id' => $users['teacher']->id,
                'position_code' => 'teacher',
                'status' => 'active',
                'source' => 'manual',
                'invited_by' => null,
                'joined_at' => $this->at(-5),
                'left_at' => null,
            ],
            [
                'id' => $this->id('member_admin_intensive'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_intensive'),
                'user_id' => $users['admin']->id,
                'position_code' => 'student',
                'status' => 'active',
                'source' => 'manual',
                'invited_by' => $users['teacher']->id,
                'joined_at' => $this->at(-5),
                'left_at' => null,
            ],
            [
                'id' => $this->id('member_hana_intensive'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_intensive'),
                'user_id' => $users['hana']->id,
                'position_code' => 'student',
                'status' => 'active',
                'source' => 'manual',
                'invited_by' => $users['teacher']->id,
                'joined_at' => $this->at(-5),
                'left_at' => null,
            ],
            [
                'id' => $this->id('member_minh_intensive'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_intensive'),
                'user_id' => $users['minh']->id,
                'position_code' => 'student',
                'status' => 'active',
                'source' => 'manual',
                'invited_by' => $users['assistant']->id,
                'joined_at' => $this->at(-4),
                'left_at' => null,
            ],
        ]);

        $this->upsert('lms_classroom_invitations', [
            [
                'id' => $this->id('invitation_pending'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_morning'),
                'email' => 'pending.japanese.learner@example.com',
                'token_hash' => 'demo-pending-japanese-learner-token',
                'position_code' => 'student',
                'status' => 'pending',
                'expires_at' => $this->at(7),
                'accepted_by' => null,
                'accepted_at' => null,
                'created_by' => $users['teacher']->id,
            ],
            [
                'id' => $this->id('invitation_accepted'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_morning'),
                'email' => $users['hana']->email,
                'token_hash' => 'demo-accepted-hana-token',
                'position_code' => 'student',
                'status' => 'accepted',
                'expires_at' => $this->at(7),
                'accepted_by' => $users['hana']->id,
                'accepted_at' => $this->at(-12),
                'created_by' => $users['teacher']->id,
            ],
        ]);

        $this->upsert('lms_classroom_courses', [[
            'id' => $this->id('class_course_morning'),
            'company_id' => $company->id,
            'classroom_id' => $this->id('class_morning'),
            'course_id' => $this->id('course_n5'),
            'course_revision_id' => $this->id('revision_n5'),
            'course_snapshot_json' => $this->json(['course_title' => 'Japanese N5 Foundation', 'revision_no' => 1]),
            'display_order' => 1,
            'starts_at' => $this->at(-14),
            'ends_at' => $this->at(60),
            'status' => 'active',
            'created_by' => $users['teacher']->id,
        ], [
            'id' => $this->id('class_course_morning_practice'),
            'company_id' => $company->id,
            'classroom_id' => $this->id('class_morning'),
            'course_id' => $this->id('course_n5_practice'),
            'course_revision_id' => $this->id('revision_n5_practice'),
            'course_snapshot_json' => $this->json(['course_title' => 'Japanese N5 Practice Pack', 'revision_no' => 1]),
            'display_order' => 2,
            'starts_at' => $this->at(-8),
            'ends_at' => $this->at(60),
            'status' => 'active',
            'created_by' => $users['teacher']->id,
        ], [
            'id' => $this->id('class_course_intensive'),
            'company_id' => $company->id,
            'classroom_id' => $this->id('class_intensive'),
            'course_id' => $this->id('course_n5'),
            'course_revision_id' => $this->id('revision_n5'),
            'course_snapshot_json' => $this->json(['course_title' => 'Japanese N5 Foundation', 'revision_no' => 1]),
            'display_order' => 1,
            'starts_at' => $this->at(-5),
            'ends_at' => $this->at(45),
            'status' => 'active',
            'created_by' => $users['teacher']->id,
        ], [
            'id' => $this->id('class_course_intensive_practice'),
            'company_id' => $company->id,
            'classroom_id' => $this->id('class_intensive'),
            'course_id' => $this->id('course_n5_practice'),
            'course_revision_id' => $this->id('revision_n5_practice'),
            'course_snapshot_json' => $this->json(['course_title' => 'Japanese N5 Practice Pack', 'revision_no' => 1]),
            'display_order' => 2,
            'starts_at' => $this->at(-4),
            'ends_at' => $this->at(45),
            'status' => 'active',
            'created_by' => $users['teacher']->id,
        ]]);
    }

    /**
     * @param  array<string, User>  $users
     */
    private function seedAssignments(Company $company, array $users): void
    {
        $this->upsert('lms_classroom_assignments', [
            [
                'id' => $this->id('assignment_quiz'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_morning'),
                'title' => 'Week 1 Quiz',
                'description' => 'Complete the first checkpoint quiz.',
                'source_type' => 'quiz',
                'source_id' => $this->id('quiz_checkpoint'),
                'source_version_id' => $this->id('quiz_version_checkpoint'),
                'source_snapshot_json' => $this->json($this->checkpointQuizSnapshot()),
                'due_at' => $this->at(5),
                'max_score' => 2,
                'pass_score' => 1.5,
                'status' => 'published',
                'created_by' => $users['teacher']->id,
                'published_at' => $this->at(-7),
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('assignment_writing'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_morning'),
                'title' => 'Self Introduction in Japanese',
                'description' => 'Write a short self introduction using polite Japanese.',
                'source_type' => 'manual',
                'source_id' => null,
                'source_version_id' => null,
                'source_snapshot_json' => $this->json(['instructions' => 'Use at least three greeting phrases.']),
                'due_at' => $this->at(-2),
                'max_score' => 10,
                'pass_score' => 6,
                'status' => 'published',
                'created_by' => $users['teacher']->id,
                'published_at' => $this->at(-9),
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('assignment_lab_shadowing'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_intensive'),
                'title' => 'Shadowing Lab: Greetings',
                'description' => 'Record or write a short reflection after practicing greeting shadowing.',
                'source_type' => 'manual',
                'source_id' => null,
                'source_version_id' => null,
                'source_snapshot_json' => $this->json(['instructions' => 'Practice twice, then describe the most difficult phrase.']),
                'due_at' => $this->at(3),
                'max_score' => 10,
                'pass_score' => 6,
                'status' => 'published',
                'created_by' => $users['teacher']->id,
                'published_at' => $this->at(-4),
                'deleted_at' => null,
            ],
            [
                'id' => $this->id('assignment_lab_closed'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_intensive'),
                'title' => 'Closed Kana Warmup',
                'description' => 'Closed practice item to verify learner closed-state UI.',
                'source_type' => 'manual',
                'source_id' => null,
                'source_version_id' => null,
                'source_snapshot_json' => $this->json(['instructions' => 'Review only.']),
                'due_at' => $this->at(-1),
                'max_score' => 5,
                'pass_score' => 3,
                'status' => 'closed',
                'created_by' => $users['assistant']->id,
                'published_at' => $this->at(-5),
                'deleted_at' => null,
            ],
        ]);

        $this->upsert('lms_submissions', [
            [
                'id' => $this->id('submission_hana'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_morning'),
                'assignment_id' => $this->id('assignment_writing'),
                'learner_id' => $users['hana']->id,
                'attempt_no' => 1,
                'is_current' => true,
                'status' => 'returned',
                'body_md' => 'はじめまして。ハナです。ベトナムから来ました。よろしくお願いします。',
                'submitted_at' => $this->at(-3),
                'returned_at' => $this->at(-1),
            ],
            [
                'id' => $this->id('submission_minh'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_morning'),
                'assignment_id' => $this->id('assignment_writing'),
                'learner_id' => $users['minh']->id,
                'attempt_no' => 1,
                'is_current' => true,
                'status' => 'submitted',
                'body_md' => 'こんにちは。ミンです。よろしくお願いします。',
                'submitted_at' => $this->at(-1),
                'returned_at' => null,
            ],
            [
                'id' => $this->id('submission_admin_writing'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_morning'),
                'assignment_id' => $this->id('assignment_writing'),
                'learner_id' => $users['admin']->id,
                'attempt_no' => 1,
                'is_current' => true,
                'status' => 'returned',
                'body_md' => 'こんにちは。トゥアンです。毎日日本語を勉強しています。よろしくお願いします。',
                'submitted_at' => $this->at(-3),
                'returned_at' => $this->at(-1),
            ],
            [
                'id' => $this->id('submission_admin_lab'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_intensive'),
                'assignment_id' => $this->id('assignment_lab_shadowing'),
                'learner_id' => $users['admin']->id,
                'attempt_no' => 1,
                'is_current' => true,
                'status' => 'draft',
                'body_md' => 'Shadowing note draft: ありがとうございます is still hard to say smoothly.',
                'submitted_at' => null,
                'returned_at' => null,
            ],
        ]);

        $this->upsert('lms_submission_files', [[
            'id' => $this->id('submission_file_hana'),
            'company_id' => $company->id,
            'submission_id' => $this->id('submission_hana'),
            'media_asset_id' => $this->id('assignment_file'),
        ]]);

        $this->upsert('lms_media_attachments', [[
            'id' => $this->id('attachment_submission'),
            'company_id' => $company->id,
            'media_asset_id' => $this->id('assignment_file'),
            'attachable_type' => 'lms_submission',
            'attachable_id' => $this->id('submission_hana'),
            'purpose' => 'submission_file',
            'display_order' => 1,
        ]]);

        $this->upsert('lms_assignment_grades', [
            [
                'id' => $this->id('grade_hana'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_morning'),
                'assignment_id' => $this->id('assignment_writing'),
                'learner_id' => $users['hana']->id,
                'submission_id' => $this->id('submission_hana'),
                'score' => 8,
                'max_score' => 10,
                'passed' => true,
                'status' => 'returned',
                'feedback_md' => 'Good structure and polite ending. Review particles は and です.',
                'graded_by' => $users['teacher']->id,
                'graded_at' => $this->at(-1),
                'returned_by' => $users['teacher']->id,
                'returned_at' => $this->at(-1),
            ],
            [
                'id' => $this->id('grade_minh'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_morning'),
                'assignment_id' => $this->id('assignment_writing'),
                'learner_id' => $users['minh']->id,
                'submission_id' => $this->id('submission_minh'),
                'score' => null,
                'max_score' => 10,
                'passed' => null,
                'status' => 'pending',
                'feedback_md' => null,
                'graded_by' => null,
                'graded_at' => null,
                'returned_by' => null,
                'returned_at' => null,
            ],
            [
                'id' => $this->id('grade_admin'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_morning'),
                'assignment_id' => $this->id('assignment_writing'),
                'learner_id' => $users['admin']->id,
                'submission_id' => $this->id('submission_admin_writing'),
                'score' => 7,
                'max_score' => 10,
                'passed' => true,
                'status' => 'needs_revision',
                'feedback_md' => 'Strong greeting flow. Please revise one sentence ending and add your country in Japanese.',
                'graded_by' => $users['teacher']->id,
                'graded_at' => $this->at(-1),
                'returned_by' => $users['teacher']->id,
                'returned_at' => $this->at(-1),
                'feedback_read_at' => null,
            ],
        ]);

        $this->upsert('lms_rubrics', [[
            'id' => $this->id('rubric_writing'),
            'company_id' => $company->id,
            'assignment_id' => $this->id('assignment_writing'),
            'title' => 'Self Introduction Rubric',
            'description' => 'Rubric for beginner Japanese self introduction.',
            'max_score' => 10,
            'status' => 'active',
            'created_by' => $users['teacher']->id,
            'deleted_at' => null,
        ]]);

        $this->upsert('lms_rubric_criteria', [
            [
                'id' => $this->id('rubric_criterion_content'),
                'company_id' => $company->id,
                'rubric_id' => $this->id('rubric_writing'),
                'title' => 'Content completeness',
                'description' => 'Includes name, country, and greeting.',
                'max_score' => 5,
                'display_order' => 1,
                'levels_json' => $this->json(['excellent' => 5, 'good' => 4, 'needs_work' => 2]),
            ],
            [
                'id' => $this->id('rubric_criterion_script'),
                'company_id' => $company->id,
                'rubric_id' => $this->id('rubric_writing'),
                'title' => 'Kana usage',
                'description' => 'Uses kana accurately for learned phrases.',
                'max_score' => 5,
                'display_order' => 2,
                'levels_json' => $this->json(['excellent' => 5, 'good' => 4, 'needs_work' => 2]),
            ],
        ]);

        $this->upsert('lms_submission_reviews', [[
            'id' => $this->id('review_hana'),
            'company_id' => $company->id,
            'submission_id' => $this->id('submission_hana'),
            'grade_id' => $this->id('grade_hana'),
            'rubric_id' => $this->id('rubric_writing'),
            'criterion_scores_json' => $this->json([
                $this->id('rubric_criterion_content') => 4,
                $this->id('rubric_criterion_script') => 4,
            ]),
            'total_score' => 8,
            'review_md' => 'Clear self-introduction with appropriate polite form.',
            'reviewed_by' => $users['teacher']->id,
            'reviewed_at' => $this->at(-1),
        ], [
            'id' => $this->id('review_admin'),
            'company_id' => $company->id,
            'submission_id' => $this->id('submission_admin_writing'),
            'grade_id' => $this->id('grade_admin'),
            'rubric_id' => $this->id('rubric_writing'),
            'criterion_scores_json' => $this->json([
                $this->id('rubric_criterion_content') => 3,
                $this->id('rubric_criterion_script') => 4,
            ]),
            'total_score' => 7,
            'review_md' => 'Good start with a clear revision target.',
            'reviewed_by' => $users['teacher']->id,
            'reviewed_at' => $this->at(-1),
        ]]);
    }

    /**
     * @param  array<string, User>  $users
     */
    private function seedLearnerRuntime(Company $company, array $users): void
    {
        $this->upsert('lms_enrollments', [
            [
                'id' => $this->id('enrollment_hana'),
                'company_id' => $company->id,
                'user_id' => $users['hana']->id,
                'course_id' => $this->id('course_n5'),
                'classroom_id' => $this->id('class_morning'),
                'classroom_course_id' => $this->id('class_course_morning'),
                'source_type' => 'classroom',
                'status' => 'active',
                'enrolled_at' => $this->at(-12),
                'completed_at' => null,
            ],
            [
                'id' => $this->id('enrollment_minh'),
                'company_id' => $company->id,
                'user_id' => $users['minh']->id,
                'course_id' => $this->id('course_n5'),
                'classroom_id' => $this->id('class_morning'),
                'classroom_course_id' => $this->id('class_course_morning'),
                'source_type' => 'classroom',
                'status' => 'active',
                'enrolled_at' => $this->at(-11),
                'completed_at' => null,
            ],
            [
                'id' => $this->id('enrollment_an'),
                'company_id' => $company->id,
                'user_id' => $users['an']->id,
                'course_id' => $this->id('course_n5'),
                'classroom_id' => $this->id('class_morning'),
                'classroom_course_id' => $this->id('class_course_morning'),
                'source_type' => 'classroom',
                'status' => 'active',
                'enrolled_at' => $this->at(-10),
                'completed_at' => null,
            ],
            [
                'id' => $this->id('enrollment_admin_morning'),
                'company_id' => $company->id,
                'user_id' => $users['admin']->id,
                'course_id' => $this->id('course_n5'),
                'classroom_id' => $this->id('class_morning'),
                'classroom_course_id' => $this->id('class_course_morning'),
                'source_type' => 'classroom',
                'status' => 'active',
                'enrolled_at' => $this->at(-9),
                'completed_at' => null,
            ],
            [
                'id' => $this->id('enrollment_admin_morning_practice'),
                'company_id' => $company->id,
                'user_id' => $users['admin']->id,
                'course_id' => $this->id('course_n5_practice'),
                'classroom_id' => $this->id('class_morning'),
                'classroom_course_id' => $this->id('class_course_morning_practice'),
                'source_type' => 'classroom',
                'status' => 'active',
                'enrolled_at' => $this->at(-8),
                'completed_at' => null,
            ],
            [
                'id' => $this->id('enrollment_admin_intensive'),
                'company_id' => $company->id,
                'user_id' => $users['admin']->id,
                'course_id' => $this->id('course_n5'),
                'classroom_id' => $this->id('class_intensive'),
                'classroom_course_id' => $this->id('class_course_intensive'),
                'source_type' => 'classroom',
                'status' => 'active',
                'enrolled_at' => $this->at(-5),
                'completed_at' => null,
            ],
            [
                'id' => $this->id('enrollment_admin_intensive_practice'),
                'company_id' => $company->id,
                'user_id' => $users['admin']->id,
                'course_id' => $this->id('course_n5_practice'),
                'classroom_id' => $this->id('class_intensive'),
                'classroom_course_id' => $this->id('class_course_intensive_practice'),
                'source_type' => 'classroom',
                'status' => 'active',
                'enrolled_at' => $this->at(-4),
                'completed_at' => null,
            ],
            [
                'id' => $this->id('enrollment_direct'),
                'company_id' => null,
                'user_id' => $users['direct']->id,
                'course_id' => $this->id('course_n5'),
                'classroom_id' => null,
                'classroom_course_id' => null,
                'source_type' => 'direct',
                'status' => 'active',
                'enrolled_at' => $this->at(-4),
                'completed_at' => null,
            ],
        ]);

        $this->upsert('lms_lesson_attempts', [
            [
                'id' => $this->id('attempt_hana_text'),
                'company_id' => $company->id,
                'user_id' => $users['hana']->id,
                'course_id' => $this->id('course_n5'),
                'lesson_id' => $this->id('lesson_text'),
                'classroom_id' => $this->id('class_morning'),
                'classroom_course_id' => $this->id('class_course_morning'),
                'status' => 'completed',
                'started_at' => $this->at(-8),
                'completed_at' => $this->at(-8)->addMinutes(18),
                'time_spent_seconds' => 1080,
                'metadata_json' => $this->json(['device' => 'desktop']),
            ],
            [
                'id' => $this->id('attempt_hana_quiz'),
                'company_id' => $company->id,
                'user_id' => $users['hana']->id,
                'course_id' => $this->id('course_n5'),
                'lesson_id' => $this->id('lesson_quiz'),
                'classroom_id' => $this->id('class_morning'),
                'classroom_course_id' => $this->id('class_course_morning'),
                'status' => 'completed',
                'started_at' => $this->at(-2),
                'completed_at' => $this->at(-2)->addMinutes(12),
                'time_spent_seconds' => 720,
                'metadata_json' => $this->json(['score' => 2, 'passed' => true]),
            ],
            [
                'id' => $this->id('attempt_an_text'),
                'company_id' => $company->id,
                'user_id' => $users['an']->id,
                'course_id' => $this->id('course_n5'),
                'lesson_id' => $this->id('lesson_text'),
                'classroom_id' => $this->id('class_morning'),
                'classroom_course_id' => $this->id('class_course_morning'),
                'status' => 'started',
                'started_at' => $this->at(-6),
                'completed_at' => null,
                'time_spent_seconds' => 180,
                'metadata_json' => $this->json(['device' => 'mobile']),
            ],
            [
                'id' => $this->id('attempt_admin_text'),
                'company_id' => $company->id,
                'user_id' => $users['admin']->id,
                'course_id' => $this->id('course_n5'),
                'lesson_id' => $this->id('lesson_text'),
                'classroom_id' => $this->id('class_morning'),
                'classroom_course_id' => $this->id('class_course_morning'),
                'status' => 'completed',
                'started_at' => $this->at(-4),
                'completed_at' => $this->at(-4)->addMinutes(16),
                'time_spent_seconds' => 960,
                'metadata_json' => $this->json(['device' => 'desktop']),
            ],
            [
                'id' => $this->id('attempt_admin_embed'),
                'company_id' => $company->id,
                'user_id' => $users['admin']->id,
                'course_id' => $this->id('course_n5'),
                'lesson_id' => $this->id('lesson_embed'),
                'classroom_id' => $this->id('class_intensive'),
                'classroom_course_id' => $this->id('class_course_intensive'),
                'status' => 'started',
                'started_at' => $this->at(-1),
                'completed_at' => null,
                'time_spent_seconds' => 420,
                'metadata_json' => $this->json(['device' => 'desktop']),
            ],
        ]);

        $greetingQuestionSnapshot = $this->checkpointGreetingQuestionSnapshot();
        $hiraganaQuestionSnapshot = $this->checkpointHiraganaQuestionSnapshot();
        $quizSettingsSnapshot = $this->checkpointQuizSettingsSnapshot();
        $quizSnapshot = $this->checkpointQuizSnapshot();

        $this->upsert('lms_quiz_attempts', [
            [
                'id' => $this->id('quiz_attempt_hana_lesson_checkpoint'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_morning'),
                'classroom_course_id' => $this->id('class_course_morning'),
                'course_id' => $this->id('course_n5'),
                'lesson_id' => $this->id('lesson_quiz'),
                'assignment_id' => null,
                'quiz_id' => $this->id('quiz_checkpoint'),
                'quiz_version_id' => $this->id('quiz_version_checkpoint'),
                'learner_id' => $users['hana']->id,
                'attempt_no' => 1,
                'source_type' => 'lesson',
                'status' => 'graded',
                'started_at' => $this->at(-2),
                'last_saved_at' => $this->at(-2)->addMinutes(10),
                'submitted_at' => $this->at(-2)->addMinutes(12),
                'graded_at' => $this->at(-2)->addMinutes(12),
                'score_released_at' => $this->at(-2)->addMinutes(12),
                'expires_at' => null,
                'time_spent_seconds' => 720,
                'score' => 2,
                'max_score' => 2,
                'passed' => true,
                'quiz_snapshot_json' => $this->json($quizSnapshot),
                'settings_snapshot_json' => $this->json($quizSettingsSnapshot),
                'question_order_json' => $this->json([$this->id('quiz_item_greeting'), $this->id('quiz_item_hiragana')]),
                'metadata_json' => $this->json(['source_label' => 'Lesson quiz checkpoint']),
            ],
            [
                'id' => $this->id('quiz_attempt_minh_assignment_checkpoint'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_morning'),
                'classroom_course_id' => $this->id('class_course_morning'),
                'course_id' => $this->id('course_n5'),
                'lesson_id' => null,
                'assignment_id' => $this->id('assignment_quiz'),
                'quiz_id' => $this->id('quiz_checkpoint'),
                'quiz_version_id' => $this->id('quiz_version_checkpoint'),
                'learner_id' => $users['minh']->id,
                'attempt_no' => 1,
                'source_type' => 'assignment',
                'status' => 'submitted',
                'started_at' => $this->at(-1),
                'last_saved_at' => $this->at(-1)->addMinutes(9),
                'submitted_at' => $this->at(-1)->addMinutes(11),
                'graded_at' => null,
                'score_released_at' => null,
                'expires_at' => null,
                'time_spent_seconds' => 660,
                'score' => null,
                'max_score' => 2,
                'passed' => null,
                'quiz_snapshot_json' => $this->json($quizSnapshot),
                'settings_snapshot_json' => $this->json($quizSettingsSnapshot),
                'question_order_json' => $this->json([$this->id('quiz_item_greeting'), $this->id('quiz_item_hiragana')]),
                'metadata_json' => $this->json(['source_label' => 'Assignment quiz submission']),
            ],
        ]);

        $this->upsert('lms_quiz_attempt_answers', [
            [
                'id' => $this->id('quiz_answer_hana_greeting'),
                'company_id' => $company->id,
                'attempt_id' => $this->id('quiz_attempt_hana_lesson_checkpoint'),
                'quiz_id' => $this->id('quiz_checkpoint'),
                'quiz_version_id' => $this->id('quiz_version_checkpoint'),
                'question_id' => $this->id('question_greeting'),
                'question_version_id' => $this->id('question_version_greeting'),
                'section_id' => $this->id('quiz_section_vocab'),
                'item_id' => $this->id('quiz_item_greeting'),
                'display_order' => 1,
                'question_type' => 'single_choice',
                'prompt_snapshot_json' => $this->json($greetingQuestionSnapshot),
                'answer_json' => $this->json(['key' => 'a']),
                'is_answered' => true,
                'is_correct' => true,
                'score' => 1,
                'max_score' => 1,
                'feedback_md' => 'Correct.',
                'answered_at' => $this->at(-2)->addMinutes(8),
                'save_sequence' => 1,
                'graded_by' => null,
                'graded_at' => $this->at(-2)->addMinutes(12),
            ],
            [
                'id' => $this->id('quiz_answer_hana_hiragana'),
                'company_id' => $company->id,
                'attempt_id' => $this->id('quiz_attempt_hana_lesson_checkpoint'),
                'quiz_id' => $this->id('quiz_checkpoint'),
                'quiz_version_id' => $this->id('quiz_version_checkpoint'),
                'question_id' => $this->id('question_hiragana'),
                'question_version_id' => $this->id('question_version_hiragana'),
                'section_id' => $this->id('quiz_section_vocab'),
                'item_id' => $this->id('quiz_item_hiragana'),
                'display_order' => 2,
                'question_type' => 'short_answer',
                'prompt_snapshot_json' => $this->json($hiraganaQuestionSnapshot),
                'answer_json' => $this->json(['text' => 'a']),
                'is_answered' => true,
                'is_correct' => true,
                'score' => 1,
                'max_score' => 1,
                'feedback_md' => 'Correct.',
                'answered_at' => $this->at(-2)->addMinutes(10),
                'save_sequence' => 2,
                'graded_by' => null,
                'graded_at' => $this->at(-2)->addMinutes(12),
            ],
            [
                'id' => $this->id('quiz_answer_minh_greeting'),
                'company_id' => $company->id,
                'attempt_id' => $this->id('quiz_attempt_minh_assignment_checkpoint'),
                'quiz_id' => $this->id('quiz_checkpoint'),
                'quiz_version_id' => $this->id('quiz_version_checkpoint'),
                'question_id' => $this->id('question_greeting'),
                'question_version_id' => $this->id('question_version_greeting'),
                'section_id' => $this->id('quiz_section_vocab'),
                'item_id' => $this->id('quiz_item_greeting'),
                'display_order' => 1,
                'question_type' => 'single_choice',
                'prompt_snapshot_json' => $this->json($greetingQuestionSnapshot),
                'answer_json' => $this->json(['key' => 'b']),
                'is_answered' => true,
                'is_correct' => null,
                'score' => null,
                'max_score' => 1,
                'feedback_md' => null,
                'answered_at' => $this->at(-1)->addMinutes(7),
                'save_sequence' => 1,
                'graded_by' => null,
                'graded_at' => null,
            ],
            [
                'id' => $this->id('quiz_answer_minh_hiragana'),
                'company_id' => $company->id,
                'attempt_id' => $this->id('quiz_attempt_minh_assignment_checkpoint'),
                'quiz_id' => $this->id('quiz_checkpoint'),
                'quiz_version_id' => $this->id('quiz_version_checkpoint'),
                'question_id' => $this->id('question_hiragana'),
                'question_version_id' => $this->id('question_version_hiragana'),
                'section_id' => $this->id('quiz_section_vocab'),
                'item_id' => $this->id('quiz_item_hiragana'),
                'display_order' => 2,
                'question_type' => 'short_answer',
                'prompt_snapshot_json' => $this->json($hiraganaQuestionSnapshot),
                'answer_json' => $this->json(['text' => 'a']),
                'is_answered' => true,
                'is_correct' => null,
                'score' => null,
                'max_score' => 1,
                'feedback_md' => null,
                'answered_at' => $this->at(-1)->addMinutes(9),
                'save_sequence' => 2,
                'graded_by' => null,
                'graded_at' => null,
            ],
        ]);

        $this->upsert('lms_assignment_grades', [[
            'id' => $this->id('grade_minh_quiz'),
            'company_id' => $company->id,
            'classroom_id' => $this->id('class_morning'),
            'assignment_id' => $this->id('assignment_quiz'),
            'learner_id' => $users['minh']->id,
            'submission_id' => null,
            'quiz_attempt_id' => $this->id('quiz_attempt_minh_assignment_checkpoint'),
            'score' => null,
            'max_score' => 2,
            'passed' => null,
            'status' => 'pending',
            'feedback_md' => null,
            'graded_by' => null,
            'graded_at' => null,
            'returned_by' => null,
            'returned_at' => null,
            'feedback_read_at' => null,
        ]]);

        $this->upsert('lms_progress', [
            [
                'id' => $this->id('progress_hana'),
                'company_id' => $company->id,
                'user_id' => $users['hana']->id,
                'course_id' => $this->id('course_n5'),
                'classroom_id' => $this->id('class_morning'),
                'progress_percent' => 60,
                'completed_lessons' => 3,
                'total_lessons' => 5,
                'last_activity_at' => $this->at(-1),
                'status' => 'in_progress',
            ],
            [
                'id' => $this->id('progress_minh'),
                'company_id' => $company->id,
                'user_id' => $users['minh']->id,
                'course_id' => $this->id('course_n5'),
                'classroom_id' => $this->id('class_morning'),
                'progress_percent' => 35,
                'completed_lessons' => 2,
                'total_lessons' => 5,
                'last_activity_at' => $this->at(-2),
                'status' => 'in_progress',
            ],
            [
                'id' => $this->id('progress_an'),
                'company_id' => $company->id,
                'user_id' => $users['an']->id,
                'course_id' => $this->id('course_n5'),
                'classroom_id' => $this->id('class_morning'),
                'progress_percent' => 10,
                'completed_lessons' => 0,
                'total_lessons' => 5,
                'last_activity_at' => $this->at(-6),
                'status' => 'in_progress',
            ],
            [
                'id' => $this->id('progress_admin_morning'),
                'company_id' => $company->id,
                'user_id' => $users['admin']->id,
                'course_id' => $this->id('course_n5'),
                'classroom_id' => $this->id('class_morning'),
                'progress_percent' => 40,
                'completed_lessons' => 2,
                'total_lessons' => 5,
                'last_activity_at' => $this->at(-1),
                'status' => 'in_progress',
            ],
            [
                'id' => $this->id('progress_admin_morning_practice'),
                'company_id' => $company->id,
                'user_id' => $users['admin']->id,
                'course_id' => $this->id('course_n5_practice'),
                'classroom_id' => $this->id('class_morning'),
                'progress_percent' => 0,
                'completed_lessons' => 0,
                'total_lessons' => 2,
                'last_activity_at' => $this->at(-8),
                'status' => 'not_started',
            ],
            [
                'id' => $this->id('progress_admin_intensive'),
                'company_id' => $company->id,
                'user_id' => $users['admin']->id,
                'course_id' => $this->id('course_n5'),
                'classroom_id' => $this->id('class_intensive'),
                'progress_percent' => 20,
                'completed_lessons' => 1,
                'total_lessons' => 5,
                'last_activity_at' => $this->at(0),
                'status' => 'in_progress',
            ],
            [
                'id' => $this->id('progress_admin_intensive_practice'),
                'company_id' => $company->id,
                'user_id' => $users['admin']->id,
                'course_id' => $this->id('course_n5_practice'),
                'classroom_id' => $this->id('class_intensive'),
                'progress_percent' => 0,
                'completed_lessons' => 0,
                'total_lessons' => 2,
                'last_activity_at' => $this->at(-4),
                'status' => 'not_started',
            ],
            [
                'id' => $this->id('progress_direct'),
                'company_id' => null,
                'user_id' => $users['direct']->id,
                'course_id' => $this->id('course_n5'),
                'classroom_id' => null,
                'progress_percent' => 0,
                'completed_lessons' => 0,
                'total_lessons' => 5,
                'last_activity_at' => null,
                'status' => 'not_started',
            ],
        ]);

        $this->upsert('lms_bookmarks', [[
            'id' => $this->id('bookmark_hana'),
            'company_id' => $company->id,
            'user_id' => $users['hana']->id,
            'course_id' => $this->id('course_n5'),
            'lesson_id' => $this->id('lesson_text'),
            'classroom_id' => $this->id('class_morning'),
            'title' => 'Review polite greetings',
            'metadata_json' => $this->json(['position' => 'section:greetings']),
        ], [
            'id' => $this->id('bookmark_admin'),
            'company_id' => $company->id,
            'user_id' => $users['admin']->id,
            'course_id' => $this->id('course_n5'),
            'lesson_id' => $this->id('lesson_embed'),
            'classroom_id' => $this->id('class_intensive'),
            'title' => 'Replay pronunciation drill',
            'metadata_json' => $this->json(['position' => 'video:02:10']),
        ]]);

        $this->upsert('lms_notes', [[
            'id' => $this->id('note_hana'),
            'company_id' => $company->id,
            'user_id' => $users['hana']->id,
            'course_id' => $this->id('course_n5'),
            'lesson_id' => $this->id('lesson_text'),
            'classroom_id' => $this->id('class_morning'),
            'body_md' => 'Remember: こんばんは is for evening, not morning.',
            'metadata_json' => $this->json(['visibility' => 'private']),
            'deleted_at' => null,
        ], [
            'id' => $this->id('note_admin'),
            'company_id' => $company->id,
            'user_id' => $users['admin']->id,
            'course_id' => $this->id('course_n5'),
            'lesson_id' => $this->id('lesson_embed'),
            'classroom_id' => $this->id('class_intensive'),
            'body_md' => 'Focus on rhythm before speed. Repeat the greeting set one more time.',
            'metadata_json' => $this->json(['visibility' => 'private']),
            'deleted_at' => null,
        ]]);
    }

    /**
     * @param  array<string, User>  $users
     */
    private function seedEngagement(Company $company, array $users): void
    {
        $this->upsert('lms_engagement_events', [
            [
                'id' => $this->id('event_lesson_completed'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_morning'),
                'user_id' => $users['hana']->id,
                'event_type' => 'lesson_completed',
                'source_type' => 'lms_lesson',
                'source_id' => $this->id('lesson_text'),
                'occurred_at' => $this->at(-8)->addMinutes(18),
                'metadata_json' => $this->json(['time_spent_seconds' => 1080]),
            ],
            [
                'id' => $this->id('event_submission_late'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_morning'),
                'user_id' => $users['an']->id,
                'event_type' => 'assignment_overdue',
                'source_type' => 'lms_classroom_assignment',
                'source_id' => $this->id('assignment_writing'),
                'occurred_at' => $this->at(-1),
                'metadata_json' => $this->json(['due_at' => $this->at(-2)->toDateTimeString()]),
            ],
            [
                'id' => $this->id('event_admin_lesson_started'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_intensive'),
                'user_id' => $users['admin']->id,
                'event_type' => 'lesson_started',
                'source_type' => 'lms_lesson',
                'source_id' => $this->id('lesson_embed'),
                'occurred_at' => $this->at(0),
                'metadata_json' => $this->json(['time_spent_seconds' => 420]),
            ],
        ]);

        $this->upsert('lms_checkins', [[
            'id' => $this->id('checkin_week1'),
            'company_id' => $company->id,
            'classroom_id' => $this->id('class_morning'),
            'context_type' => 'classroom_week',
            'context_id' => $this->id('class_course_morning'),
            'title' => 'Week 1 Confidence Check',
            'description' => 'Quick check-in after greetings and hiragana intro.',
            'checkin_type' => 'mood',
            'questions_json' => $this->json([
                ['key' => 'confidence', 'type' => 'scale', 'label' => 'How confident are you with greetings?'],
                ['key' => 'blocker', 'type' => 'text', 'label' => 'What is blocking you?'],
            ]),
            'status' => 'open',
            'opens_at' => $this->at(-3),
            'closes_at' => $this->at(4),
            'created_by' => $users['teacher']->id,
            'deleted_at' => null,
        ]]);

        $this->upsert('lms_checkin_responses', [
            [
                'id' => $this->id('response_hana'),
                'company_id' => $company->id,
                'checkin_id' => $this->id('checkin_week1'),
                'classroom_id' => $this->id('class_morning'),
                'user_id' => $users['hana']->id,
                'answers_json' => $this->json(['confidence' => 4, 'blocker' => 'Need more listening practice']),
                'status' => 'submitted',
                'responded_at' => $this->at(-2),
            ],
            [
                'id' => $this->id('response_minh'),
                'company_id' => $company->id,
                'checkin_id' => $this->id('checkin_week1'),
                'classroom_id' => $this->id('class_morning'),
                'user_id' => $users['minh']->id,
                'answers_json' => $this->json(['confidence' => 3, 'blocker' => 'Kana recognition']),
                'status' => 'submitted',
                'responded_at' => $this->at(-1),
            ],
        ]);

        $this->upsert('lms_reminders', [[
            'id' => $this->id('reminder_an'),
            'company_id' => $company->id,
            'classroom_id' => $this->id('class_morning'),
            'user_id' => $users['an']->id,
            'reminder_type' => 'assignment_due',
            'channel' => 'in_app',
            'source_type' => 'lms_classroom_assignment',
            'source_id' => $this->id('assignment_writing'),
            'title' => 'Submit your self introduction',
            'message' => 'Your writing assignment is overdue. Please submit it before the next class.',
            'status' => 'pending',
            'scheduled_at' => $this->at(1),
            'sent_at' => null,
            'read_at' => null,
            'created_by' => $users['teacher']->id,
        ]]);

        $this->upsert('lms_feedback_templates', [[
            'id' => $this->id('feedback_template'),
            'company_id' => $company->id,
            'title' => 'Beginner Writing Feedback',
            'body_md' => 'Good effort. Review sentence ending and particle usage before resubmitting.',
            'category' => 'writing',
            'status' => 'active',
            'created_by' => $users['teacher']->id,
            'deleted_at' => null,
        ]]);

        $this->upsert('lms_learner_engagement_summaries', [
            [
                'id' => $this->id('summary_hana'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_morning'),
                'user_id' => $users['hana']->id,
                'last_activity_at' => $this->at(-1),
                'lessons_completed_count' => 3,
                'assignments_submitted_count' => 1,
                'assignments_overdue_count' => 0,
                'checkins_missed_count' => 0,
                'feedback_unread_count' => 0,
                'participation_score' => 88,
                'risk_level' => 'normal',
                'metrics_json' => $this->json(['quiz_passed' => true]),
            ],
            [
                'id' => $this->id('summary_minh'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_morning'),
                'user_id' => $users['minh']->id,
                'last_activity_at' => $this->at(-1),
                'lessons_completed_count' => 2,
                'assignments_submitted_count' => 1,
                'assignments_overdue_count' => 0,
                'checkins_missed_count' => 0,
                'feedback_unread_count' => 1,
                'participation_score' => 72,
                'risk_level' => 'watch',
                'metrics_json' => $this->json(['needs_review' => ['hiragana']]),
            ],
            [
                'id' => $this->id('summary_an'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_morning'),
                'user_id' => $users['an']->id,
                'last_activity_at' => $this->at(-6),
                'lessons_completed_count' => 0,
                'assignments_submitted_count' => 0,
                'assignments_overdue_count' => 1,
                'checkins_missed_count' => 1,
                'feedback_unread_count' => 0,
                'participation_score' => 25,
                'risk_level' => 'high',
                'metrics_json' => $this->json(['inactive_days' => 6]),
            ],
            [
                'id' => $this->id('summary_admin_morning'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_morning'),
                'user_id' => $users['admin']->id,
                'last_activity_at' => $this->at(-1),
                'lessons_completed_count' => 2,
                'assignments_submitted_count' => 1,
                'assignments_overdue_count' => 0,
                'checkins_missed_count' => 0,
                'feedback_unread_count' => 1,
                'participation_score' => 78,
                'risk_level' => 'normal',
                'metrics_json' => $this->json(['needs_revision' => true]),
            ],
            [
                'id' => $this->id('summary_admin_intensive'),
                'company_id' => $company->id,
                'classroom_id' => $this->id('class_intensive'),
                'user_id' => $users['admin']->id,
                'last_activity_at' => $this->at(0),
                'lessons_completed_count' => 1,
                'assignments_submitted_count' => 0,
                'assignments_overdue_count' => 0,
                'checkins_missed_count' => 0,
                'feedback_unread_count' => 0,
                'participation_score' => 64,
                'risk_level' => 'watch',
                'metrics_json' => $this->json(['draft_assignment' => true]),
            ],
        ]);

        $this->upsert('lms_learning_recommendations', [[
            'id' => $this->id('recommendation_an'),
            'company_id' => $company->id,
            'classroom_id' => $this->id('class_morning'),
            'user_id' => $users['an']->id,
            'recommendation_type' => 'review_lesson',
            'source_type' => 'lms_lesson',
            'source_id' => $this->id('lesson_text'),
            'title' => 'Review greetings before the next class',
            'reason' => 'Low activity and overdue writing assignment.',
            'priority' => 10,
            'status' => 'open',
            'due_at' => $this->at(2),
            'completed_at' => null,
        ]]);

        $this->upsert('lms_engagement_rules', [[
            'id' => $this->id('engagement_rule'),
            'company_id' => $company->id,
            'classroom_id' => $this->id('class_morning'),
            'name' => 'Inactive learner with overdue assignment',
            'rule_type' => 'risk_detection',
            'conditions_json' => $this->json(['inactive_days_gte' => 5, 'overdue_assignments_gte' => 1]),
            'actions_json' => $this->json(['create_alert' => true, 'create_reminder' => true]),
            'status' => 'active',
            'created_by' => $users['teacher']->id,
            'deleted_at' => null,
        ]]);

        $this->upsert('lms_engagement_alerts', [[
            'id' => $this->id('engagement_alert'),
            'company_id' => $company->id,
            'classroom_id' => $this->id('class_morning'),
            'user_id' => $users['an']->id,
            'rule_id' => $this->id('engagement_rule'),
            'alert_type' => 'learner_at_risk',
            'risk_level' => 'high',
            'status' => 'open',
            'reason' => 'No lesson completion for six days and writing assignment is overdue.',
            'metadata_json' => $this->json(['inactive_days' => 6, 'overdue_assignments' => 1]),
            'resolved_at' => null,
            'resolved_by' => null,
        ]]);
    }

    /**
     * @param  array<string, User>  $users
     */
    private function seedReporting(Company $company, array $users): void
    {
        $statDate = $this->at(0)->toDateString();

        $this->upsert('lms_classroom_stats', [[
            'id' => $this->id('classroom_stats'),
            'company_id' => $company->id,
            'classroom_id' => $this->id('class_morning'),
            'stat_date' => $statDate,
            'learner_count' => 4,
            'active_learner_count' => 3,
            'completion_rate' => 36.25,
            'pending_submission_count' => 1,
            'overdue_assignment_count' => 1,
            'ungraded_submission_count' => 1,
            'metrics_json' => $this->json(['risk_high' => 1, 'risk_watch' => 1, 'risk_normal' => 2]),
            'refreshed_at' => $this->at(0),
        ]]);

        $this->upsert('lms_course_stats', [[
            'id' => $this->id('course_stats'),
            'company_id' => $company->id,
            'course_id' => $this->id('course_n5'),
            'stat_date' => $statDate,
            'attached_classroom_count' => 2,
            'learner_count' => 5,
            'average_completion_rate' => 27.5,
            'completed_learner_count' => 0,
            'metrics_json' => $this->json(['direct_enrollments' => 1, 'classroom_enrollments' => 5]),
            'refreshed_at' => $this->at(0),
        ]]);

        $this->upsert('lms_learner_stats', [[
            'id' => $this->id('learner_stats_hana'),
            'company_id' => $company->id,
            'user_id' => $users['hana']->id,
            'classroom_id' => $this->id('class_morning'),
            'course_id' => $this->id('course_n5'),
            'stat_date' => $statDate,
            'progress_percent' => 60,
            'completed_lessons_count' => 3,
            'pending_assignments_count' => 0,
            'overdue_assignments_count' => 0,
            'unread_feedback_count' => 0,
            'metrics_json' => $this->json(['last_submission_score' => 8]),
            'refreshed_at' => $this->at(0),
        ]]);

        $this->upsert('lms_report_snapshots', [[
            'id' => $this->id('report_snapshot'),
            'company_id' => $company->id,
            'report_type' => 'classroom_progress',
            'filters_json' => $this->json(['classroom_id' => $this->id('class_morning'), 'course_id' => $this->id('course_n5')]),
            'snapshot_json' => $this->json([
                'classroom' => 'Japanese N5 Morning Cohort',
                'learner_count' => 4,
                'at_risk_count' => 1,
                'pending_submission_count' => 1,
            ]),
            'status' => 'ready',
            'created_by' => $users['teacher']->id,
            'generated_at' => $this->at(0),
            'expires_at' => $this->at(30),
        ]]);
    }

    /**
     * @return array<string, mixed>
     */
    private function checkpointGreetingQuestionSnapshot(): array
    {
        return [
            'prompt_md' => 'Which phrase means "Good morning" in Japanese?',
            'question_type' => 'single_choice',
            'choices_json' => [
                ['key' => 'a', 'text' => 'おはようございます'],
                ['key' => 'b', 'text' => 'こんばんは'],
                ['key' => 'c', 'text' => 'さようなら'],
            ],
            'correct_answer_json' => ['key' => 'a'],
            'explanation_md' => 'おはようございます is the polite morning greeting.',
            'grading_method' => 'auto',
            'points' => 1,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function checkpointHiraganaQuestionSnapshot(): array
    {
        return [
            'prompt_md' => 'Write the romaji reading for あ.',
            'question_type' => 'short_answer',
            'choices_json' => null,
            'correct_answer_json' => ['accepted' => ['a']],
            'explanation_md' => 'あ is read as "a".',
            'grading_method' => 'auto',
            'points' => 1,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function checkpointQuizSettingsSnapshot(): array
    {
        return [
            'time_limit_minutes' => 15,
            'attempt_limit' => 2,
            'pass_score' => 1.5,
            'show_result_policy' => 'after_submit',
            'review_policy_json' => [
                'show_correct_answers' => true,
                'show_explanations' => true,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function checkpointQuizSnapshot(): array
    {
        return [
            'quiz' => [
                'id' => $this->id('quiz_checkpoint'),
                'title' => 'Japanese N5 Week 1 Checkpoint',
                'description' => 'Short checkpoint for greetings and hiragana.',
                'quiz_type' => 'checkpoint',
            ],
            'settings' => $this->checkpointQuizSettingsSnapshot(),
            'items' => [
                [
                    'id' => $this->id('quiz_item_greeting'),
                    'question_id' => $this->id('question_greeting'),
                    'question_version_id' => $this->id('question_version_greeting'),
                    'section_id' => $this->id('quiz_section_vocab'),
                    'display_order' => 1,
                    'points' => 1,
                    'question_snapshot' => $this->checkpointGreetingQuestionSnapshot(),
                ],
                [
                    'id' => $this->id('quiz_item_hiragana'),
                    'question_id' => $this->id('question_hiragana'),
                    'question_version_id' => $this->id('question_version_hiragana'),
                    'section_id' => $this->id('quiz_section_vocab'),
                    'display_order' => 2,
                    'points' => 1,
                    'question_snapshot' => $this->checkpointHiraganaQuestionSnapshot(),
                ],
            ],
        ];
    }

    private function id(string $key): string
    {
        $namespace = in_array($key, self::MASTER_TAXONOMY_KEYS, true)
            ? 'lms-master-data'
            : self::DEMO_SEED_NAMESPACE;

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
