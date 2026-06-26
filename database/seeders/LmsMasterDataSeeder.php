<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\Core\Models\Company;
use Modules\Core\Support\DefaultCompany;
use Modules\Core\Support\Uuid\Uuid7;

class LmsMasterDataSeeder extends Seeder
{
    private const SEED_NAMESPACE = 'lms-master-data';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $company = app(DefaultCompany::class)->resolve();

            $this->seedJapaneseQuestionTaxonomy($company);
        }, 3);
    }

    private function seedJapaneseQuestionTaxonomy(Company $company): void
    {
        $this->upsert('lms_question_subjects', [[
            'id' => $this->id('subject_japanese'),
            'company_id' => $company->id,
            'name' => 'Japanese',
            'code' => 'JPN',
            'description' => 'Japanese language learning content.',
            'display_order' => 1,
        ]]);

        $this->upsert('lms_question_levels', [
            [
                'id' => $this->id('level_n5'),
                'company_id' => $company->id,
                'name' => 'JLPT N5',
                'code' => 'JLPT_N5',
                'description' => 'Beginner Japanese level.',
                'display_order' => 1,
            ],
            [
                'id' => $this->id('level_n4'),
                'company_id' => $company->id,
                'name' => 'JLPT N4',
                'code' => 'JLPT_N4',
                'description' => 'Elementary Japanese level.',
                'display_order' => 2,
            ],
            [
                'id' => $this->id('level_n3'),
                'company_id' => $company->id,
                'name' => 'JLPT N3',
                'code' => 'JLPT_N3',
                'description' => 'Intermediate Japanese level.',
                'display_order' => 3,
            ],
            [
                'id' => $this->id('level_n2'),
                'company_id' => $company->id,
                'name' => 'JLPT N2',
                'code' => 'JLPT_N2',
                'description' => 'Upper-intermediate Japanese level.',
                'display_order' => 4,
            ],
            [
                'id' => $this->id('level_n1'),
                'company_id' => $company->id,
                'name' => 'JLPT N1',
                'code' => 'JLPT_N1',
                'description' => 'Advanced Japanese level.',
                'display_order' => 5,
            ],
        ]);

        $this->upsert('lms_question_topics', [
            $this->topic('topic_greeting', $company, 'Greetings', 'JPN_GREETING', 'Aisatsu and classroom phrases.', 1),
            $this->topic('topic_hiragana', $company, 'Hiragana', 'JPN_HIRAGANA', 'Basic kana recognition.', 2),
            $this->topic('topic_katakana', $company, 'Katakana', 'JPN_KATAKANA', 'Katakana reading and loanword practice.', 3),
            $this->topic('topic_kanji', $company, 'Kanji', 'JPN_KANJI', 'Kanji recognition and meaning.', 4),
            $this->topic('topic_vocabulary', $company, 'Vocabulary', 'JPN_VOCABULARY', 'Core Japanese vocabulary.', 5),
            $this->topic('topic_grammar', $company, 'Grammar', 'JPN_GRAMMAR', 'Sentence patterns and grammar usage.', 6),
            $this->topic('topic_reading', $company, 'Reading', 'JPN_READING', 'Reading comprehension practice.', 7),
            $this->topic('topic_listening', $company, 'Listening', 'JPN_LISTENING', 'Listening comprehension practice.', 8),
            $this->topic('topic_speaking', $company, 'Speaking', 'JPN_SPEAKING', 'Speaking and pronunciation practice.', 9),
            $this->topic('topic_writing', $company, 'Writing', 'JPN_WRITING', 'Writing and composition practice.', 10),
            $this->topic('topic_conversation', $company, 'Conversation', 'JPN_CONVERSATION', 'Practical conversation scenarios.', 11),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function topic(string $idKey, Company $company, string $name, string $code, string $description, int $displayOrder): array
    {
        return [
            'id' => $this->id($idKey),
            'company_id' => $company->id,
            'subject_id' => $this->id('subject_japanese'),
            'name' => $name,
            'code' => $code,
            'description' => $description,
            'display_order' => $displayOrder,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function upsert(string $table, array $rows): void
    {
        $now = now();

        foreach ($rows as $row) {
            $row['created_at'] ??= $now;
            $row['updated_at'] ??= $now;

            DB::table($table)->updateOrInsert(['id' => $row['id']], $row);
        }
    }

    private function id(string $key): string
    {
        return Uuid7::forSeed(self::SEED_NAMESPACE, $key);
    }
}
