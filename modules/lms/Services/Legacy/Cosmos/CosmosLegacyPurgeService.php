<?php

namespace Modules\LMS\Services\Legacy\Cosmos;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Modules\Core\Models\Company;

class CosmosLegacyPurgeService
{
    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function purge(array $options, ?Command $command = null): array
    {
        $company = $this->company((string) ($options['company'] ?? 'opendev'));
        $dryRun = (bool) ($options['dry-run'] ?? false);
        $force = (bool) ($options['force'] ?? false);
        $disk = (string) ($options['disk'] ?? 'public');

        if (! $dryRun && ! $force) {
            throw new InvalidArgumentException('Use --force to purge imported Cosmos data.');
        }

        $ids = $this->targetIds($company);
        $mediaPaths = DB::table('lms_media_assets')
            ->whereIn('id', $ids['lms_media_assets'])
            ->pluck('path')
            ->map(fn (mixed $path): string => (string) $path)
            ->filter()
            ->values()
            ->all();

        $summary = [
            'dry_run' => $dryRun,
            'company' => $company->slug,
            'disk' => $disk,
            'targets' => array_map('count', $ids),
            'media_files' => count($mediaPaths),
            'deleted' => [],
        ];

        if ($dryRun) {
            return $summary;
        }

        DB::transaction(function () use ($ids, &$summary): void {
            $quizIds = $ids['lms_quizzes'];
            $questionIds = $ids['lms_question_bank_questions'];
            $lessonIds = $ids['lms_lessons'];
            $courseIds = $ids['lms_courses'];
            $mediaIds = $ids['lms_media_assets'];
            $seriesIds = $ids['lms_content_series'];
            $flashcardDeckIds = $ids['lms_flashcard_decks'];
            $flashcardCardIds = $ids['lms_flashcard_cards'];
            $flashcardVersionIds = $ids['lms_flashcard_deck_versions'];

            $summary['deleted']['lms_classroom_assignments'] = $this->deleteWhereIn('lms_classroom_assignments', 'source_id', $quizIds, [
                ['source_type', '=', 'quiz'],
            ]);
            $summary['deleted']['lms_quiz_attempt_answers'] = $this->deleteWhereIn('lms_quiz_attempt_answers', 'quiz_id', $quizIds);
            $summary['deleted']['lms_quiz_attempts'] = $this->deleteWhereIn('lms_quiz_attempts', 'quiz_id', $quizIds);
            $summary['deleted']['lms_lesson_quiz_bindings'] = $this->deleteWhereIn('lms_lesson_quiz_bindings', 'quiz_id', $quizIds);
            $summary['deleted']['lms_content_series_quizzes'] = $this->deleteWhereIn('lms_content_series_quizzes', 'quiz_id', $quizIds)
                + $this->deleteWhereIn('lms_content_series_quizzes', 'series_id', $seriesIds);
            $summary['deleted']['lms_quiz_question_items'] = $this->deleteWhereIn('lms_quiz_question_items', 'quiz_id', $quizIds)
                + $this->deleteWhereIn('lms_quiz_question_items', 'question_id', $questionIds);
            $summary['deleted']['lms_quiz_sections'] = $this->deleteWhereIn('lms_quiz_sections', 'quiz_id', $quizIds);
            $summary['deleted']['lms_quiz_settings'] = $this->deleteWhereIn('lms_quiz_settings', 'quiz_id', $quizIds);
            $summary['deleted']['lms_quiz_versions'] = $this->deleteWhereIn('lms_quiz_versions', 'quiz_id', $quizIds);
            $summary['deleted']['lms_quizzes'] = $this->deleteWhereIn('lms_quizzes', 'id', $quizIds);

            $summary['deleted']['lms_media_attachments'] = $this->deleteWhereIn('lms_media_attachments', 'attachable_id', $questionIds, [
                ['attachable_type', '=', 'lms_question_bank_question'],
            ]) + $this->deleteWhereIn('lms_media_attachments', 'media_asset_id', $mediaIds);
            $summary['deleted']['lms_question_versions'] = $this->deleteWhereIn('lms_question_versions', 'question_id', $questionIds);
            $summary['deleted']['lms_question_bank_questions'] = $this->deleteWhereIn('lms_question_bank_questions', 'id', $questionIds);

            $summary['deleted']['lms_content_series_lessons'] = $this->deleteWhereIn('lms_content_series_lessons', 'lesson_id', $lessonIds)
                + $this->deleteWhereIn('lms_content_series_lessons', 'series_id', $seriesIds);
            $summary['deleted']['lms_lesson_flashcard_bindings'] = $this->deleteWhereIn('lms_lesson_flashcard_bindings', 'lesson_id', $lessonIds)
                + $this->deleteWhereIn('lms_lesson_flashcard_bindings', 'flashcard_deck_id', $flashcardDeckIds);
            $summary['deleted']['lms_lesson_attempts'] = $this->deleteWhereIn('lms_lesson_attempts', 'lesson_id', $lessonIds);
            $summary['deleted']['lms_lessons'] = $this->deleteWhereIn('lms_lessons', 'id', $lessonIds);
            $summary['deleted']['lms_course_modules'] = $this->deleteWhereIn('lms_course_modules', 'course_id', $courseIds);
            $summary['deleted']['lms_courses'] = $this->deleteWhereIn('lms_courses', 'id', $courseIds);
            $summary['deleted']['lms_flashcard_deck_versions'] = $this->deleteWhereIn('lms_flashcard_deck_versions', 'id', $flashcardVersionIds)
                + $this->deleteWhereIn('lms_flashcard_deck_versions', 'deck_id', $flashcardDeckIds);
            $summary['deleted']['lms_flashcard_cards'] = $this->deleteWhereIn('lms_flashcard_cards', 'id', $flashcardCardIds)
                + $this->deleteWhereIn('lms_flashcard_cards', 'deck_id', $flashcardDeckIds);
            $summary['deleted']['lms_flashcard_decks'] = $this->deleteWhereIn('lms_flashcard_decks', 'id', $flashcardDeckIds);
            $summary['deleted']['lms_content_series'] = $this->deleteWhereIn('lms_content_series', 'id', $seriesIds);
            $summary['deleted']['lms_media_assets'] = $this->deleteWhereIn('lms_media_assets', 'id', $mediaIds);
            $summary['deleted']['legacy_import_mappings'] = DB::table('legacy_import_mappings')->where('source', 'cosmos')->delete();
            $summary['deleted']['legacy_import_runs'] = DB::table('legacy_import_runs')->where('source', 'cosmos_db_2023_07_16')->delete();
        });

        foreach (array_chunk($mediaPaths, 500) as $paths) {
            Storage::disk($disk)->delete($paths);
        }

        $this->line($command, 'Cosmos legacy data purged.');

        return $summary;
    }

    /**
     * @return array<string, list<string>>
     */
    private function targetIds(Company $company): array
    {
        $tables = [
            'lms_content_series',
            'lms_courses',
            'lms_flashcard_cards',
            'lms_flashcard_deck_versions',
            'lms_flashcard_decks',
            'lms_lessons',
            'lms_media_assets',
            'lms_question_bank_questions',
            'lms_quizzes',
        ];

        $ids = array_fill_keys($tables, []);

        foreach (DB::table('legacy_import_mappings')
            ->where('source', 'cosmos')
            ->whereIn('target_table', $tables)
            ->orderBy('target_table')
            ->orderBy('target_id')
            ->select(['target_table', 'target_id'])
            ->cursor() as $row) {
            $ids[(string) $row->target_table][] = (string) $row->target_id;
        }

        $courseIds = DB::table('lms_courses')
            ->where('company_id', $company->id)
            ->where('slug', 'legacy-cosmos-flashcard-library')
            ->pluck('id')
            ->all();
        $ids['lms_courses'] = $this->mergeIds($ids['lms_courses'], $courseIds);
        $ids['lms_lessons'] = $this->mergeIds(
            $ids['lms_lessons'],
            DB::table('lms_lessons')
                ->whereIn('course_id', $ids['lms_courses'])
                ->pluck('id')
                ->all(),
        );
        $ids['lms_flashcard_decks'] = $this->mergeIds(
            $ids['lms_flashcard_decks'],
            DB::table('lms_lesson_flashcard_bindings')
                ->whereIn('lesson_id', $ids['lms_lessons'])
                ->pluck('flashcard_deck_id')
                ->all(),
        );
        $ids['lms_flashcard_cards'] = $this->mergeIds(
            $ids['lms_flashcard_cards'],
            DB::table('lms_flashcard_cards')
                ->whereIn('deck_id', $ids['lms_flashcard_decks'])
                ->pluck('id')
                ->all(),
        );
        $ids['lms_flashcard_deck_versions'] = $this->mergeIds(
            $ids['lms_flashcard_deck_versions'],
            DB::table('lms_flashcard_deck_versions')
                ->whereIn('deck_id', $ids['lms_flashcard_decks'])
                ->pluck('id')
                ->all(),
        );
        $ids['lms_content_series'] = $this->mergeIds(
            $ids['lms_content_series'],
            DB::table('lms_content_series')
                ->where('company_id', $company->id)
                ->where('source', 'cosmos')
                ->pluck('id')
                ->all(),
        );
        $ids['lms_media_assets'] = $this->mergeIds(
            $ids['lms_media_assets'],
            DB::table('lms_media_assets')
                ->where('company_id', $company->id)
                ->whereRaw("metadata_json->>'source' = ?", ['cosmos'])
                ->pluck('id')
                ->all(),
        );
        $ids['lms_question_bank_questions'] = $this->mergeIds(
            $ids['lms_question_bank_questions'],
            DB::table('lms_question_bank_questions')
                ->where('company_id', $company->id)
                ->whereRaw("metadata_json->'legacy'->>'source' = ?", ['cosmos'])
                ->pluck('id')
                ->all(),
        );

        foreach ($ids as $table => $tableIds) {
            $ids[$table] = $this->mergeIds($tableIds);
        }

        return $ids;
    }

    /**
     * @param  array<int, mixed>  ...$idSets
     * @return list<string>
     */
    private function mergeIds(array ...$idSets): array
    {
        $ids = [];
        foreach ($idSets as $idSet) {
            foreach ($idSet as $id) {
                $ids[] = (string) $id;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param  list<string>  $ids
     * @param  list<array{0: string, 1: string, 2: mixed}>  $extraWheres
     */
    private function deleteWhereIn(string $table, string $column, array $ids, array $extraWheres = []): int
    {
        if ($ids === []) {
            return 0;
        }

        $deleted = 0;
        foreach (array_chunk($ids, 500) as $chunk) {
            $query = DB::table($table)->whereIn($column, $chunk);
            foreach ($extraWheres as [$whereColumn, $operator, $value]) {
                $query->where($whereColumn, $operator, $value);
            }
            $deleted += $query->delete();
        }

        return $deleted;
    }

    private function company(string $slug): Company
    {
        $company = Company::query()->where('slug', $slug)->first();

        if (! $company instanceof Company) {
            throw new InvalidArgumentException("Company not found: {$slug}");
        }

        return $company;
    }

    private function line(?Command $command, string $message): void
    {
        if ($command instanceof Command) {
            $command->line($message);
        }
    }
}
