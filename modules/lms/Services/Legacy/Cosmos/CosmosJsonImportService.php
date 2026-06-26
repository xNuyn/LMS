<?php

namespace Modules\LMS\Services\Legacy\Cosmos;

use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Modules\Core\Models\Company;
use Modules\Core\Support\Uuid\Uuid7;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

class CosmosJsonImportService
{
    private const Source = 'cosmos';

    private string $companyId;

    private string $runId;

    private string $disk;

    private string $mediaPrefix;

    private bool $dryRun;

    /** @var array<string, mixed> */
    private array $summary = [];

    /** @var array<string, string> */
    private array $subjectIds = [];

    /** @var array<string, string> */
    private array $levelIds = [];

    /** @var array<string, string> */
    private array $topicIds = [];

    /** @var array<string, array<string, mixed>> */
    private array $questionSnapshots = [];

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function import(array $options, ?Command $command = null): array
    {
        ini_set('memory_limit', '1024M');

        $path = $this->stagingPath((string) $options['path']);
        $company = $this->company((string) $options['company']);
        $this->companyId = (string) $company->id;
        $this->runId = Uuid7::forSeed('legacy-cosmos', 'import-run:'.now()->format('YmdHisv'));
        $this->disk = (string) ($options['disk'] ?? 'public');
        $this->mediaPrefix = trim((string) ($options['media-prefix'] ?? 'lms/legacy/cosmos'), '/');
        $this->dryRun = (bool) ($options['dry-run'] ?? false);
        $only = $this->onlySet($options['only'] ?? null);

        $this->validateManifest($path);
        $this->summary = [
            'dry_run' => $this->dryRun,
            'path' => $path,
            'company' => $company->slug,
            'disk' => $this->disk,
            'media_prefix' => $this->mediaPrefix,
        ];

        if (! $this->dryRun) {
            DB::table('legacy_import_runs')->insert([
                'id' => $this->runId,
                'source' => 'cosmos_db_2023_07_16',
                'status' => 'running',
                'started_at' => now(),
                'summary_json' => $this->json(['path' => $path]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        try {
            if ($this->shouldRun($only, 'taxonomy')) {
                $this->importTaxonomy($path, $command);
            }

            if ($this->shouldRun($only, 'media')) {
                $this->importMedia($path, $command);
            }

            if ($this->shouldRun($only, 'questions')) {
                $this->importQuestions($path, $command);
            }

            if ($this->shouldRun($only, 'quizzes')) {
                $this->importQuizzes($path, $command);
            }

            if ($this->shouldRun($only, 'flashcards')) {
                $this->importFlashcards($path, $command);
            }

            if (! $this->dryRun) {
                DB::table('legacy_import_runs')->where('id', $this->runId)->update([
                    'status' => 'completed',
                    'finished_at' => now(),
                    'summary_json' => $this->json($this->summary),
                    'updated_at' => now(),
                ]);
            }

            return $this->summary;
        } catch (\Throwable $throwable) {
            if (! $this->dryRun) {
                DB::table('legacy_import_runs')->where('id', $this->runId)->update([
                    'status' => 'failed',
                    'finished_at' => now(),
                    'summary_json' => $this->json([...$this->summary, 'error' => $throwable->getMessage()]),
                    'updated_at' => now(),
                ]);
            }

            throw $throwable;
        }
    }

    private function importTaxonomy(string $path, ?Command $command): void
    {
        $this->line($command, 'Importing taxonomy...');

        $subjects = [];
        $levels = [];
        $topics = [];
        $now = now();

        foreach ($this->readJsonl("{$path}/taxonomy_manifest.jsonl") as $row) {
            $subjectName = (string) ($row['subject'] ?? 'Legacy Cosmos');
            $subjectCode = $this->code($subjectName);
            $subjectId = $this->subjectId($subjectName);
            $subjects[$subjectCode] = [
                'id' => $subjectId,
                'company_id' => $this->companyId,
                'name' => $subjectName,
                'code' => $subjectCode,
                'description' => 'Imported from Cosmos legacy data.',
                'display_order' => 900,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (is_string($row['level'] ?? null) && $row['level'] !== '') {
                $levelName = (string) $row['level'];
                $levels[$this->code($levelName)] = [
                    'id' => $this->levelId($levelName),
                    'company_id' => $this->companyId,
                    'name' => $levelName,
                    'code' => $this->code($levelName),
                    'description' => 'Imported from Cosmos legacy data.',
                    'display_order' => $this->levelOrder($levelName),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if (is_string($row['topic'] ?? null) && $row['topic'] !== '') {
                $topicName = (string) $row['topic'];
                $topicCode = $this->topicCode($subjectName, $topicName);
                $topics[$topicCode] = [
                    'id' => $this->topicId($subjectName, $topicName),
                    'company_id' => $this->companyId,
                    'subject_id' => $subjectId,
                    'name' => $topicName,
                    'code' => $topicCode,
                    'description' => 'Imported from Cosmos legacy data.',
                    'display_order' => 900,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if (! $this->dryRun) {
            $this->upsert('lms_question_subjects', array_values($subjects), ['name', 'description', 'display_order', 'updated_at']);
            $this->upsert('lms_question_levels', array_values($levels), ['name', 'description', 'display_order', 'updated_at']);
            $this->upsert('lms_question_topics', array_values($topics), ['subject_id', 'name', 'description', 'display_order', 'updated_at']);
        }

        $this->summary['taxonomy'] = [
            'subjects' => count($subjects),
            'levels' => count($levels),
            'topics' => count($topics),
        ];
    }

    private function importMedia(string $path, ?Command $command): void
    {
        $this->line($command, 'Importing media...');

        $rows = [];
        $mappings = [];
        $now = now();
        $count = 0;

        foreach ($this->readJsonl("{$path}/media_manifest.jsonl") as $row) {
            $stableKey = (string) $row['stable_key'];
            $asset = $row['asset'];
            $legacy = $row['legacy'];
            $fileName = (string) $legacy['file_name'];
            $quizUuid = (string) $legacy['old_quiz_uuid'];
            $targetPath = "{$this->mediaPrefix}/quizzes/{$quizUuid}/{$fileName}";
            $mediaId = $this->uuid('media', $stableKey);
            $mediaFile = [
                'path' => null,
                'mime_type' => (string) $asset['mime_type'],
                'size_bytes' => (int) $asset['size_bytes'],
                'checksum' => $asset['sha256'] ?? null,
                'normalization' => null,
            ];

            if (! $this->dryRun) {
                $sourcePath = base_path((string) $legacy['source_path']);
                if (! is_file($sourcePath)) {
                    throw new RuntimeException("Missing source media file: {$sourcePath}");
                }

                $mediaFile = $this->mediaFileForImport($sourcePath, $asset);

                if (! Storage::disk($this->disk)->exists($targetPath) || $mediaFile['normalization'] !== null) {
                    $stream = fopen($mediaFile['path'], 'rb');
                    if ($stream === false) {
                        throw new RuntimeException("Unable to open source media file: {$mediaFile['path']}");
                    }

                    try {
                        Storage::disk($this->disk)->put($targetPath, $stream);
                    } finally {
                        fclose($stream);
                        if (($mediaFile['temporary'] ?? false) === true) {
                            @unlink($mediaFile['path']);
                        }
                    }
                }
            }

            $metadata = ['legacy' => $legacy, 'usage' => $row['usage'] ?? [], 'source' => 'cosmos'];
            if ($mediaFile['normalization'] !== null) {
                $metadata['normalization'] = $mediaFile['normalization'];
            }

            $rows[] = [
                'id' => $mediaId,
                'company_id' => $this->companyId,
                'disk' => $this->disk,
                'path' => $targetPath,
                'original_name' => $fileName,
                'mime_type' => $mediaFile['mime_type'],
                'size_bytes' => $mediaFile['size_bytes'],
                'checksum' => $mediaFile['checksum'],
                'asset_type' => (string) $asset['asset_type'],
                'title' => $fileName,
                'metadata_json' => $this->json($metadata),
                'uploaded_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ];
            $mappings[] = $this->mappingRow('media_manifest', $stableKey, 'lms_media_assets', $mediaId, $row);
            $count++;

            if (count($rows) >= 500) {
                $this->flushMedia($rows, $mappings);
                $rows = [];
                $mappings = [];
            }
        }

        $this->flushMedia($rows, $mappings);
        $this->summary['media'] = $count;
    }

    /**
     * @param  array<string, mixed>  $asset
     * @return array{path: string, mime_type: string, size_bytes: int, checksum: string|null, normalization: array<string, mixed>|null, temporary?: bool}
     */
    private function mediaFileForImport(string $sourcePath, array $asset): array
    {
        if (($asset['asset_type'] ?? null) !== 'audio' || ! $this->isAsfContainer($sourcePath)) {
            return [
                'path' => $sourcePath,
                'mime_type' => (string) $asset['mime_type'],
                'size_bytes' => (int) $asset['size_bytes'],
                'checksum' => $asset['sha256'] ?? null,
                'normalization' => null,
            ];
        }

        $targetPath = $this->transcodeAudioToMp3($sourcePath);

        return [
            'path' => $targetPath,
            'mime_type' => 'audio/mpeg',
            'size_bytes' => filesize($targetPath) ?: 0,
            'checksum' => hash_file('sha256', $targetPath) ?: null,
            'normalization' => [
                'source_container' => 'asf',
                'transcoded_to' => 'audio/mpeg',
                'tool' => 'ffmpeg',
            ],
            'temporary' => true,
        ];
    }

    private function isAsfContainer(string $path): bool
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return false;
        }

        try {
            $bytes = fread($handle, 16);
        } finally {
            fclose($handle);
        }

        return is_string($bytes) && bin2hex($bytes) === '3026b2758e66cf11a6d900aa0062ce6c';
    }

    private function transcodeAudioToMp3(string $sourcePath): string
    {
        $ffmpeg = (new ExecutableFinder)->find('ffmpeg');
        if ($ffmpeg === null) {
            throw new RuntimeException('ffmpeg is required to transcode legacy ASF audio files to browser-playable MP3.');
        }

        $temporaryPath = tempnam(sys_get_temp_dir(), 'cosmos-audio-');
        if ($temporaryPath === false) {
            throw new RuntimeException('Unable to create temporary file for audio transcoding.');
        }

        $targetPath = "{$temporaryPath}.mp3";
        @unlink($temporaryPath);

        $process = new Process([
            $ffmpeg,
            '-y',
            '-hide_banner',
            '-loglevel',
            'error',
            '-i',
            $sourcePath,
            '-vn',
            '-codec:a',
            'libmp3lame',
            '-b:a',
            '128k',
            $targetPath,
        ]);
        $process->setTimeout(120);
        $process->run();

        if (! $process->isSuccessful() || ! is_file($targetPath)) {
            @unlink($targetPath);

            throw new RuntimeException("Unable to transcode legacy audio file: {$sourcePath}. {$process->getErrorOutput()}");
        }

        return $targetPath;
    }

    private function importQuestions(string $path, ?Command $command): void
    {
        $this->line($command, 'Importing questions...');
        $this->loadTaxonomyIds($path);

        $questionRows = [];
        $versionRows = [];
        $attachmentRows = [];
        $mappingRows = [];
        $now = now();
        $count = 0;

        foreach ($this->readJsonl("{$path}/questions.jsonl") as $row) {
            $stableKey = (string) $row['stable_key'];
            $questionId = $this->uuid('question', $stableKey);
            $versionId = $this->uuid('question-version', "{$stableKey}:version:1");
            $question = $row['question'];
            $taxonomy = $row['taxonomy'];
            $stimulus = $this->resolveStimulus($question['stimulus_json'] ?? null);
            $metadata = ['legacy' => $row['legacy'], 'taxonomy' => $taxonomy, 'quality' => $row['quality']];
            $snapshot = [
                'id' => $questionId,
                'question_type' => $question['question_type'],
                'prompt_md' => $question['prompt_md'],
                'stimulus_json' => $stimulus,
                'choices_json' => $question['choices_json'] ?? null,
                'correct_answer_json' => $question['correct_answer_json'] ?? null,
                'answer_schema_json' => $question['answer_schema_json'] ?? null,
                'explanation_md' => $question['explanation_md'] ?? null,
                'points' => $question['points'] ?? 1,
                'difficulty' => $question['difficulty'] ?? null,
                'grading_method' => $question['grading_method'] ?? 'auto',
                'metadata_json' => $metadata,
            ];

            $this->questionSnapshots[$stableKey] = $snapshot;
            $questionRows[] = [
                'id' => $questionId,
                'company_id' => $this->companyId,
                'subject_id' => $this->subjectId((string) ($taxonomy['subject'] ?? 'Legacy Cosmos')),
                'level_id' => $this->nullableLevelId($taxonomy['level'] ?? null),
                'topic_id' => $this->nullableTopicId((string) ($taxonomy['subject'] ?? 'Legacy Cosmos'), $taxonomy['topic'] ?? null),
                'parent_question_id' => null,
                'question_type' => $question['question_type'],
                'prompt_md' => $question['prompt_md'] !== '' ? $question['prompt_md'] : '[Missing prompt]',
                'stimulus_json' => $this->jsonOrNull($stimulus),
                'choices_json' => $this->jsonOrNull($question['choices_json'] ?? null),
                'correct_answer_json' => $this->jsonOrNull($question['correct_answer_json'] ?? null),
                'answer_schema_json' => $this->jsonOrNull($question['answer_schema_json'] ?? null),
                'explanation_md' => $question['explanation_md'] ?? null,
                'points' => $question['points'] ?? 1,
                'difficulty' => $question['difficulty'] ?? null,
                'grading_method' => $question['grading_method'] ?? 'auto',
                'metadata_json' => $this->json($metadata),
                'status' => $question['status'] ?? 'draft',
                'visibility' => $question['visibility'] ?? 'company',
                'created_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ];
            $versionRows[] = [
                'id' => $versionId,
                'company_id' => $this->companyId,
                'question_id' => $questionId,
                'version_no' => 1,
                'snapshot_json' => $this->json($snapshot),
                'created_by' => null,
                'created_at' => $now,
            ];
            $mappingRows[] = $this->mappingRow('questions', $stableKey, 'lms_question_bank_questions', $questionId, $row);
            $mappingRows[] = $this->mappingRow('question_versions', "{$stableKey}:version:1", 'lms_question_versions', $versionId, ['question_stable_key' => $stableKey]);

            foreach (($stimulus['media'] ?? []) as $index => $media) {
                if (($media['source'] ?? null) !== 'media_asset') {
                    continue;
                }

                $attachmentRows[] = [
                    'id' => $this->uuid('media-attachment', "{$stableKey}:{$media['media_asset_id']}"),
                    'company_id' => $this->companyId,
                    'media_asset_id' => $media['media_asset_id'],
                    'attachable_type' => 'lms_question_bank_question',
                    'attachable_id' => $questionId,
                    'purpose' => 'question_stimulus',
                    'display_order' => $index + 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            $count++;
            if (count($questionRows) >= 500) {
                $this->flushQuestions($questionRows, $versionRows, $attachmentRows, $mappingRows);
                $questionRows = [];
                $versionRows = [];
                $attachmentRows = [];
                $mappingRows = [];
            }
        }

        $this->flushQuestions($questionRows, $versionRows, $attachmentRows, $mappingRows);
        $this->summary['questions'] = $count;
    }

    private function importQuizzes(string $path, ?Command $command): void
    {
        $this->line($command, 'Importing quizzes...');

        if ($this->questionSnapshots === []) {
            $this->loadQuestionSnapshots($path);
        }

        $quizzes = $this->keyedByStableKey($this->readJsonl("{$path}/quizzes.jsonl"));
        $sections = $this->keyedByStableKey($this->readJsonl("{$path}/quiz_sections.jsonl"));
        $itemsByQuiz = [];
        foreach ($this->readJsonl("{$path}/quiz_items.jsonl") as $item) {
            $itemsByQuiz[(string) $item['quiz_stable_key']][] = $item;
        }

        $now = now();
        $quizRows = [];
        $settingRows = [];
        $sectionRows = [];
        $itemRows = [];
        $versionRows = [];
        $seriesRows = [];
        $seriesQuizRows = [];
        $mappingRows = [];
        $quizCount = 0;
        $quizVersionCount = 0;
        $quizItemCount = 0;
        $seriesQuizCount = 0;

        foreach ($quizzes as $stableKey => $row) {
            $quizId = $this->uuid('quiz', $stableKey);
            $quiz = $row['quiz'];
            $settings = $row['settings'];
            $quizRows[] = [
                'id' => $quizId,
                'company_id' => $this->companyId,
                'title' => $quiz['title'],
                'description' => $quiz['description'] ?? null,
                'quiz_type' => $quiz['quiz_type'],
                'status' => $quiz['status'],
                'visibility' => $quiz['visibility'],
                'created_by' => null,
                'published_at' => $quiz['status'] === 'published' ? $now : null,
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ];
            $questionCount = count($itemsByQuiz[$stableKey] ?? []);

            $settingRows[] = [
                'id' => $this->uuid('quiz-setting', $stableKey),
                'company_id' => $this->companyId,
                'quiz_id' => $quizId,
                'time_limit_minutes' => $settings['time_limit_minutes'] ?? null,
                'attempt_limit' => $settings['attempt_limit'] ?? null,
                'available_from' => null,
                'available_until' => null,
                'shuffle_questions' => (bool) ($settings['shuffle_questions'] ?? false),
                'shuffle_choices' => (bool) ($settings['shuffle_choices'] ?? false),
                'randomize_sections' => (bool) ($settings['randomize_sections'] ?? false),
                'pass_score' => $settings['pass_score'] ?? null,
                'grading_mode' => $settings['grading_mode'] ?? 'auto',
                'question_selection_mode' => $settings['question_selection_mode'] ?? 'fixed',
                'question_count' => $questionCount > 0 ? $questionCount : null,
                'show_result_policy' => $settings['show_result_policy'] ?? 'after_submit',
                'review_policy_json' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $mappingRows[] = $this->mappingRow('quizzes', $stableKey, 'lms_quizzes', $quizId, $row);
            $quizCount++;

            $snapshotSections = [];
            foreach ($sections as $sectionKey => $section) {
                if (($section['quiz_stable_key'] ?? null) !== $stableKey) {
                    continue;
                }

                $sectionId = $this->uuid('quiz-section', $sectionKey);
                $sectionTitle = Str::limit((string) $section['title'], 255, '');
                $sectionRows[] = [
                    'id' => $sectionId,
                    'company_id' => $this->companyId,
                    'quiz_id' => $quizId,
                    'title' => $sectionTitle,
                    'display_order' => $section['display_order'] ?? 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $snapshotSections[] = [
                    'id' => $sectionId,
                    'title' => $sectionTitle,
                    'display_order' => $section['display_order'] ?? 0,
                ];
                $mappingRows[] = $this->mappingRow('quiz_sections', $sectionKey, 'lms_quiz_sections', $sectionId, $section);
            }

            $snapshotItems = [];
            $seriesQuestionCounts = [];
            $seriesTaxonomy = [];
            foreach ($itemsByQuiz[$stableKey] ?? [] as $item) {
                $itemStableKey = (string) $item['stable_key'];
                $questionStableKey = (string) $item['question_stable_key'];
                $questionSnapshot = $this->questionSnapshots[$questionStableKey] ?? null;
                $sourceSet = $this->sourceSetFromSnapshot($questionSnapshot);
                if ($sourceSet !== null) {
                    $seriesQuestionCounts[$sourceSet] = ($seriesQuestionCounts[$sourceSet] ?? 0) + 1;
                    $seriesTaxonomy[$sourceSet] ??= data_get($questionSnapshot, 'metadata_json.taxonomy', []);
                }
                $questionId = $this->uuid('question', $questionStableKey);
                $questionVersionId = $this->uuid('question-version', "{$questionStableKey}:version:1");
                $sectionId = $this->uuid('quiz-section', (string) $item['section_stable_key']);
                $itemId = $this->uuid('quiz-item', $itemStableKey);
                $itemRows[] = [
                    'id' => $itemId,
                    'company_id' => $this->companyId,
                    'quiz_id' => $quizId,
                    'section_id' => $sectionId,
                    'item_type' => 'fixed_question',
                    'question_id' => $questionId,
                    'question_version_id' => $questionVersionId,
                    'pool_filter_json' => null,
                    'draw_count' => null,
                    'display_order' => $item['display_order'] ?? 0,
                    'points' => $item['points'] ?? null,
                    'is_required' => (bool) ($item['is_required'] ?? true),
                    'settings_json' => $this->json($item['settings_json'] ?? []),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $quizItemCount++;
                $snapshotItems[] = [
                    'id' => $itemId,
                    'section_id' => $sectionId,
                    'item_type' => 'fixed_question',
                    'question_id' => $questionId,
                    'question_version_id' => $questionVersionId,
                    'question_snapshot' => $questionSnapshot,
                    'pool_filter_json' => null,
                    'draw_count' => null,
                    'display_order' => $item['display_order'] ?? 0,
                    'points' => $item['points'] ?? null,
                    'is_required' => (bool) ($item['is_required'] ?? true),
                ];
                $mappingRows[] = $this->mappingRow('quiz_items', $itemStableKey, 'lms_quiz_question_items', $itemId, $item);
            }

            if ($seriesQuestionCounts !== []) {
                $primarySourceSet = array_key_first($seriesQuestionCounts);
                $primaryCount = 0;
                foreach ($seriesQuestionCounts as $sourceSet => $questionCount) {
                    if ($questionCount > $primaryCount) {
                        $primarySourceSet = $sourceSet;
                        $primaryCount = $questionCount;
                    }
                }

                foreach ($seriesQuestionCounts as $sourceSet => $questionCount) {
                    $taxonomy = is_array($seriesTaxonomy[$sourceSet] ?? null) ? $seriesTaxonomy[$sourceSet] : [];
                    $seriesId = $this->seriesId($sourceSet);
                    $seriesRows[$seriesId] = $this->seriesRow($sourceSet, $taxonomy, $now);
                    $seriesQuizRows[$this->uuid('content-series-quiz', "{$sourceSet}:{$stableKey}")] = [
                        'id' => $this->uuid('content-series-quiz', "{$sourceSet}:{$stableKey}"),
                        'company_id' => $this->companyId,
                        'series_id' => $seriesId,
                        'quiz_id' => $quizId,
                        'display_order' => (int) data_get($row, 'legacy.old_quiz_id', $quizCount),
                        'is_primary' => $sourceSet === $primarySourceSet,
                        'question_count' => $questionCount,
                        'metadata_json' => $this->json([
                            'source' => self::Source,
                            'quiz_stable_key' => $stableKey,
                            'series_source_set' => $sourceSet,
                        ]),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    $mappingRows[] = $this->mappingRow('content_series', $sourceSet, 'lms_content_series', $seriesId, ['source_set' => $sourceSet, 'taxonomy' => $taxonomy]);
                    $mappingRows[] = $this->mappingRow('content_series_quizzes', "{$sourceSet}:{$stableKey}", 'lms_content_series_quizzes', $this->uuid('content-series-quiz', "{$sourceSet}:{$stableKey}"), ['source_set' => $sourceSet, 'quiz_stable_key' => $stableKey]);
                    $seriesQuizCount++;
                }
            }

            if ($quiz['status'] === 'published') {
                $versionId = $this->uuid('quiz-version', "{$stableKey}:version:1");
                $versionRows[] = [
                    'id' => $versionId,
                    'company_id' => $this->companyId,
                    'quiz_id' => $quizId,
                    'version_no' => 1,
                    'snapshot_json' => $this->json([
                        'quiz' => [
                            'id' => $quizId,
                            'title' => $quiz['title'],
                            'description' => $quiz['description'] ?? null,
                            'quiz_type' => $quiz['quiz_type'],
                            'visibility' => $quiz['visibility'],
                        ],
                        'settings' => $settings,
                        'sections' => $snapshotSections,
                        'items' => $snapshotItems,
                    ]),
                    'created_by' => null,
                    'created_at' => $now,
                ];
                $mappingRows[] = $this->mappingRow('quiz_versions', "{$stableKey}:version:1", 'lms_quiz_versions', $versionId, ['quiz_stable_key' => $stableKey]);
                $quizVersionCount++;
            }

            if (count($quizRows) >= 100) {
                $this->flushQuizzes($quizRows, $settingRows, $sectionRows, $itemRows, $versionRows, $seriesRows, $seriesQuizRows, $mappingRows);
                $quizRows = [];
                $settingRows = [];
                $sectionRows = [];
                $itemRows = [];
                $versionRows = [];
                $seriesRows = [];
                $seriesQuizRows = [];
                $mappingRows = [];
            }
        }

        $this->flushQuizzes($quizRows, $settingRows, $sectionRows, $itemRows, $versionRows, $seriesRows, $seriesQuizRows, $mappingRows);

        $this->summary['quizzes'] = $quizCount;
        $this->summary['quiz_versions'] = $quizVersionCount;
        $this->summary['quiz_items'] = $quizItemCount;
        $this->summary['quiz_series_links'] = $seriesQuizCount;
    }

    private function importFlashcards(string $path, ?Command $command): void
    {
        $this->line($command, 'Importing flashcards...');

        $decks = $this->readJsonl("{$path}/flashcard_decks.jsonl");
        $now = now();
        $courseId = $this->uuid('flashcard-library', 'course');
        $moduleRows = [];
        $lessonRows = [];
        $bindingRows = [];
        $flashcardDeckRows = [];
        $flashcardCardRows = [];
        $flashcardVersionRows = [];
        $seriesRows = [];
        $seriesLessonRows = [];
        $mappingRows = [];
        $moduleIds = [];
        $seriesLessonCount = 0;

        if (! $this->dryRun) {
            DB::table('lms_courses')->upsert([[
                'id' => $courseId,
                'company_id' => $this->companyId,
                'title' => 'Legacy Cosmos Flashcard Library',
                'slug' => 'legacy-cosmos-flashcard-library',
                'subtitle' => 'Technical import container',
                'description' => 'Draft/private container for imported Cosmos flashcards. Not a learner-facing course.',
                'cover_media_id' => null,
                'language' => 'ja',
                'difficulty' => null,
                'estimated_duration_minutes' => null,
                'status' => 'draft',
                'created_by' => null,
                'updated_by' => null,
                'published_at' => null,
                'archived_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ]], ['id'], ['title', 'subtitle', 'description', 'language', 'status', 'updated_at']);
        }

        foreach ($decks as $index => $deck) {
            $moduleTitle = $this->flashcardModuleTitle($deck);
            $moduleStableKey = 'cosmos:flashcard-library:module:'.$this->code($moduleTitle);
            $moduleId = $moduleIds[$moduleStableKey] ??= $this->uuid('flashcard-module', $moduleStableKey);

            if (! isset($moduleRows[$moduleStableKey])) {
                $moduleRows[$moduleStableKey] = [
                    'id' => $moduleId,
                    'company_id' => $this->companyId,
                    'course_id' => $courseId,
                    'title' => $moduleTitle,
                    'description' => 'Imported Cosmos flashcards.',
                    'display_order' => count($moduleRows) + 1,
                    'status' => 'draft',
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ];
            }

            $stableKey = (string) $deck['stable_key'];
            $deckId = $this->uuid('flashcard-deck-bank', $stableKey);
            $versionId = $this->uuid('flashcard-deck-version', "{$stableKey}:v1");
            $lessonId = $this->uuid('flashcard-lesson', $stableKey);
            $bindingId = $this->uuid('flashcard-binding', $stableKey);
            $snapshotCards = [];
            foreach (array_values($deck['cards'] ?? []) as $cardIndex => $card) {
                $cardStableKey = (string) ($card['stable_key'] ?? "{$stableKey}:card:{$cardIndex}");
                $cardId = $this->uuid('flashcard-card', $cardStableKey);
                $snapshotCards[] = [
                    'id' => $cardId,
                    'front' => (string) ($card['front'] ?? ''),
                    'back' => (string) ($card['back'] ?? ''),
                    'hint' => null,
                    'media' => [],
                    'display_order' => $cardIndex,
                ];
                $mappingRows[] = $this->mappingRow('flashcard_cards', $cardStableKey, 'lms_flashcard_cards', $cardId, ['deck_stable_key' => $stableKey]);
            }
            $flashcardDeckRows[] = [
                'id' => $deckId,
                'company_id' => $this->companyId,
                'title' => $deck['lesson']['title'],
                'slug' => $this->lessonSlug($deck),
                'description' => 'Imported Cosmos flashcard deck.',
                'language' => 'ja',
                'status' => 'published',
                'visibility' => 'private',
                'created_by' => null,
                'published_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ];
            foreach ($snapshotCards as $card) {
                $flashcardCardRows[] = [
                    'id' => $card['id'],
                    'company_id' => $this->companyId,
                    'deck_id' => $deckId,
                    'front_md' => $card['front'],
                    'back_md' => $card['back'],
                    'hint_md' => null,
                    'media_json' => $this->json([]),
                    'display_order' => $card['display_order'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            $snapshot = [
                'deck' => [
                    'id' => $deckId,
                    'title' => $deck['lesson']['title'],
                    'slug' => $this->lessonSlug($deck),
                    'description' => 'Imported Cosmos flashcard deck.',
                    'language' => 'ja',
                    'visibility' => 'private',
                ],
                'cards' => $snapshotCards,
            ];
            $flashcardVersionRows[] = [
                'id' => $versionId,
                'company_id' => $this->companyId,
                'deck_id' => $deckId,
                'version_no' => 1,
                'snapshot_json' => $this->json($snapshot),
                'created_by' => null,
                'created_at' => $now,
            ];
            $lessonRows[] = [
                'id' => $lessonId,
                'company_id' => $this->companyId,
                'course_id' => $courseId,
                'module_id' => $moduleId,
                'title' => $deck['lesson']['title'],
                'slug' => $this->lessonSlug($deck),
                'lesson_type' => 'flashcard',
                'display_order' => $index + 1,
                'estimated_duration_minutes' => null,
                'is_free_preview' => false,
                'status' => 'draft',
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ];
            $bindingRows[] = [
                'id' => $bindingId,
                'company_id' => $this->companyId,
                'lesson_id' => $lessonId,
                'flashcard_deck_id' => $deckId,
                'flashcard_deck_version_id' => $versionId,
                'flashcard_snapshot_json' => $this->json($snapshot),
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $mappingRows[] = $this->mappingRow('flashcard_decks', $stableKey, 'lms_flashcard_decks', $deckId, $deck);
            $mappingRows[] = $this->mappingRow('flashcard_deck_versions', "{$stableKey}:v1", 'lms_flashcard_deck_versions', $versionId, ['deck_stable_key' => $stableKey, 'version_no' => 1]);
            $mappingRows[] = $this->mappingRow('flashcard_lessons', "{$stableKey}:lesson", 'lms_lessons', $lessonId, $deck);
            $mappingRows[] = $this->mappingRow('flashcard_bindings', "{$stableKey}:binding", 'lms_lesson_flashcard_bindings', $bindingId, ['deck_stable_key' => $stableKey]);

            $sourceSet = $this->sourceSetFromTaxonomy($deck['taxonomy'] ?? []);
            if ($sourceSet !== null) {
                $seriesId = $this->seriesId($sourceSet);
                $seriesRows[$seriesId] = $this->seriesRow($sourceSet, $deck['taxonomy'] ?? [], $now);
                $seriesLessonId = $this->uuid('content-series-lesson', "{$sourceSet}:{$stableKey}");
                $seriesLessonRows[$seriesLessonId] = [
                    'id' => $seriesLessonId,
                    'company_id' => $this->companyId,
                    'series_id' => $seriesId,
                    'lesson_id' => $lessonId,
                    'display_order' => (int) data_get($deck, 'legacy.old_quizlet_id', count($lessonRows)),
                    'is_primary' => true,
                    'card_count' => count($deck['cards'] ?? []),
                    'metadata_json' => $this->json([
                        'source' => self::Source,
                        'deck_stable_key' => $stableKey,
                        'series_source_set' => $sourceSet,
                    ]),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $mappingRows[] = $this->mappingRow('content_series', $sourceSet, 'lms_content_series', $seriesId, ['source_set' => $sourceSet, 'taxonomy' => $deck['taxonomy'] ?? []]);
                $mappingRows[] = $this->mappingRow('content_series_lessons', "{$sourceSet}:{$stableKey}", 'lms_content_series_lessons', $seriesLessonId, ['source_set' => $sourceSet, 'deck_stable_key' => $stableKey]);
                $seriesLessonCount++;
            }
        }

        if (! $this->dryRun) {
            $this->upsert('lms_course_modules', array_values($moduleRows), ['title', 'description', 'display_order', 'status', 'updated_at', 'deleted_at']);
            $this->upsert('lms_flashcard_decks', $flashcardDeckRows, ['title', 'slug', 'description', 'language', 'status', 'visibility', 'published_at', 'updated_at', 'deleted_at']);
            $this->upsert('lms_flashcard_cards', $flashcardCardRows, ['front_md', 'back_md', 'hint_md', 'media_json', 'display_order', 'updated_at']);
            $this->upsert('lms_flashcard_deck_versions', $flashcardVersionRows, ['snapshot_json', 'created_by', 'created_at']);
            $this->upsert('lms_lessons', $lessonRows, ['module_id', 'title', 'slug', 'display_order', 'status', 'updated_at', 'deleted_at']);
            $this->upsert('lms_lesson_flashcard_bindings', $bindingRows, ['flashcard_deck_id', 'flashcard_deck_version_id', 'flashcard_snapshot_json', 'updated_at']);
            $this->upsert('lms_content_series', array_values($seriesRows), ['subject_id', 'level_id', 'name', 'series_type', 'skill', 'source', 'source_key', 'description', 'metadata_json', 'updated_at']);
            $this->upsert('lms_content_series_lessons', array_values($seriesLessonRows), ['display_order', 'is_primary', 'card_count', 'metadata_json', 'updated_at']);
            DB::table('legacy_import_mappings')
                ->where('source', self::Source)
                ->where('source_table', 'flashcard_decks')
                ->where('target_table', 'lms_lessons')
                ->delete();
            $this->upsertMappings($mappingRows);
        }

        $this->summary['flashcard_decks'] = count($decks);
        $this->summary['flashcard_cards'] = array_sum(array_map(fn (array $deck): int => count($deck['cards'] ?? []), $decks));
        $this->summary['flashcard_series_links'] = $seriesLessonCount;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<int, array<string, mixed>>  $mappings
     */
    private function flushMedia(array $rows, array $mappings): void
    {
        if ($rows === [] || $this->dryRun) {
            return;
        }

        $this->upsert('lms_media_assets', $rows, ['disk', 'path', 'original_name', 'mime_type', 'size_bytes', 'checksum', 'asset_type', 'title', 'metadata_json', 'updated_at', 'deleted_at']);
        $this->upsertMappings($mappings);
    }

    /**
     * @param  array<int, array<string, mixed>>  $questions
     * @param  array<int, array<string, mixed>>  $versions
     * @param  array<int, array<string, mixed>>  $attachments
     * @param  array<int, array<string, mixed>>  $mappings
     */
    private function flushQuestions(array $questions, array $versions, array $attachments, array $mappings): void
    {
        if ($questions === [] || $this->dryRun) {
            return;
        }

        $this->upsert('lms_question_bank_questions', $questions, ['subject_id', 'level_id', 'topic_id', 'question_type', 'prompt_md', 'stimulus_json', 'choices_json', 'correct_answer_json', 'answer_schema_json', 'explanation_md', 'points', 'difficulty', 'grading_method', 'metadata_json', 'status', 'visibility', 'updated_at', 'deleted_at']);
        $this->upsert('lms_question_versions', $versions, ['snapshot_json', 'created_at']);
        $this->upsert('lms_media_attachments', $attachments, ['media_asset_id', 'attachable_type', 'attachable_id', 'purpose', 'display_order', 'updated_at']);
        $this->upsertMappings($mappings);
    }

    /**
     * @param  array<int, array<string, mixed>>  $quizzes
     * @param  array<int, array<string, mixed>>  $settings
     * @param  array<int, array<string, mixed>>  $sections
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<int, array<string, mixed>>  $versions
     * @param  array<string, array<string, mixed>>  $series
     * @param  array<string, array<string, mixed>>  $seriesQuizzes
     * @param  array<int, array<string, mixed>>  $mappings
     */
    private function flushQuizzes(array $quizzes, array $settings, array $sections, array $items, array $versions, array $series, array $seriesQuizzes, array $mappings): void
    {
        if ($quizzes === [] || $this->dryRun) {
            return;
        }

        $this->upsert('lms_quizzes', $quizzes, ['title', 'description', 'quiz_type', 'status', 'visibility', 'published_at', 'updated_at', 'deleted_at']);
        $this->upsert('lms_quiz_settings', $settings, ['time_limit_minutes', 'attempt_limit', 'shuffle_questions', 'shuffle_choices', 'randomize_sections', 'pass_score', 'grading_mode', 'question_selection_mode', 'question_count', 'show_result_policy', 'updated_at']);
        $this->upsert('lms_quiz_sections', $sections, ['title', 'display_order', 'updated_at']);
        $this->upsert('lms_quiz_question_items', $items, ['section_id', 'question_id', 'question_version_id', 'display_order', 'points', 'is_required', 'settings_json', 'updated_at']);
        $this->upsert('lms_quiz_versions', $versions, ['snapshot_json', 'created_at']);
        $this->upsert('lms_content_series', array_values($series), ['subject_id', 'level_id', 'name', 'series_type', 'skill', 'source', 'source_key', 'description', 'metadata_json', 'updated_at']);
        $this->upsert('lms_content_series_quizzes', array_values($seriesQuizzes), ['display_order', 'is_primary', 'question_count', 'metadata_json', 'updated_at']);
        $this->upsertMappings($mappings);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  list<string>  $update
     */
    private function upsert(string $table, array $rows, array $update): void
    {
        if ($rows === []) {
            return;
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table($table)->upsert($chunk, ['id'], $update);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function upsertMappings(array $rows): void
    {
        if ($rows === [] || $this->dryRun) {
            return;
        }

        $uniqueRows = [];
        foreach ($rows as $row) {
            $uniqueRows[$row['source'].'|'.$row['source_table'].'|'.$row['source_id'].'|'.$row['target_table']] = $row;
        }

        foreach (array_chunk(array_values($uniqueRows), 500) as $chunk) {
            DB::table('legacy_import_mappings')->upsert(
                $chunk,
                ['source', 'source_table', 'source_id', 'target_table'],
                ['run_id', 'target_id', 'checksum', 'source_payload_json', 'updated_at'],
            );
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function mappingRow(string $sourceTable, string $sourceId, string $targetTable, string $targetId, array $payload): array
    {
        return [
            'id' => $this->uuid('mapping', "{$sourceTable}:{$sourceId}:{$targetTable}"),
            'run_id' => $this->runId,
            'source' => self::Source,
            'source_table' => $sourceTable,
            'source_id' => $sourceId,
            'target_table' => $targetTable,
            'target_id' => $targetId,
            'checksum' => hash('sha256', $this->json($payload)),
            'source_payload_json' => $this->json($payload),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveStimulus(mixed $stimulus): ?array
    {
        if (! is_array($stimulus)) {
            return null;
        }

        $media = [];
        foreach (($stimulus['media'] ?? []) as $item) {
            if (! is_array($item)) {
                continue;
            }

            $legacyMediaKey = $item['legacy_media_key'] ?? null;
            if (! is_string($legacyMediaKey)) {
                continue;
            }

            $media[] = [
                'type' => $item['type'] ?? 'other',
                'source' => 'media_asset',
                'media_asset_id' => $this->uuid('media', $legacyMediaKey),
                'title' => $item['title'] ?? null,
            ];
        }

        return $media === [] ? null : ['media' => $media];
    }

    private function loadTaxonomyIds(string $path): void
    {
        foreach ($this->readJsonl("{$path}/taxonomy_manifest.jsonl") as $row) {
            $subject = (string) ($row['subject'] ?? 'Legacy Cosmos');
            $this->subjectId($subject);
            if (is_string($row['level'] ?? null) && $row['level'] !== '') {
                $this->levelId((string) $row['level']);
            }
            if (is_string($row['topic'] ?? null) && $row['topic'] !== '') {
                $this->topicId($subject, (string) $row['topic']);
            }
        }
    }

    private function loadQuestionSnapshots(string $path): void
    {
        $this->loadTaxonomyIds($path);
        foreach ($this->readJsonl("{$path}/questions.jsonl") as $row) {
            $question = $row['question'];
            $stableKey = (string) $row['stable_key'];
            $this->questionSnapshots[$stableKey] = [
                'id' => $this->uuid('question', $stableKey),
                'question_type' => $question['question_type'],
                'prompt_md' => $question['prompt_md'],
                'stimulus_json' => $this->resolveStimulus($question['stimulus_json'] ?? null),
                'choices_json' => $question['choices_json'] ?? null,
                'correct_answer_json' => $question['correct_answer_json'] ?? null,
                'answer_schema_json' => $question['answer_schema_json'] ?? null,
                'explanation_md' => $question['explanation_md'] ?? null,
                'points' => $question['points'] ?? 1,
                'difficulty' => $question['difficulty'] ?? null,
                'grading_method' => $question['grading_method'] ?? 'auto',
                'metadata_json' => ['legacy' => $row['legacy'], 'taxonomy' => $row['taxonomy'], 'quality' => $row['quality']],
            ];
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<string, array<string, mixed>>
     */
    private function keyedByStableKey(array $rows): array
    {
        $keyed = [];
        foreach ($rows as $row) {
            $keyed[(string) $row['stable_key']] = $row;
        }

        return $keyed;
    }

    /**
     * @param  array<string, mixed>|null  $snapshot
     */
    private function sourceSetFromSnapshot(?array $snapshot): ?string
    {
        if ($snapshot === null) {
            return null;
        }

        return $this->sourceSetFromTaxonomy(data_get($snapshot, 'metadata_json.taxonomy', []));
    }

    private function sourceSetFromTaxonomy(mixed $taxonomy): ?string
    {
        $sourceSet = is_array($taxonomy) ? trim((string) ($taxonomy['source_set'] ?? '')) : '';

        return $sourceSet !== '' && $sourceSet !== 'unknown' ? $sourceSet : null;
    }

    private function seriesId(string $sourceSet): string
    {
        return $this->uuid('content-series', $sourceSet);
    }

    private function seriesSlug(string $sourceSet): string
    {
        $slug = Str::slug($sourceSet);

        if ($slug === '') {
            $slug = 'series-'.substr(hash('sha1', $sourceSet), 0, 12);
        }

        return Str::limit($slug, 255, '');
    }

    /**
     * @param  array<string, mixed>  $taxonomy
     * @return array<string, mixed>
     */
    private function seriesRow(string $sourceSet, array $taxonomy, mixed $now): array
    {
        $subject = (string) ($taxonomy['subject'] ?? 'Legacy Cosmos');
        $seriesTaxonomy = Arr::except($taxonomy, ['lesson']);

        return [
            'id' => $this->seriesId($sourceSet),
            'company_id' => $this->companyId,
            'subject_id' => $this->subjectId($subject),
            'level_id' => $this->nullableLevelId($taxonomy['level'] ?? null),
            'name' => Str::limit($sourceSet, 255, ''),
            'slug' => $this->seriesSlug($sourceSet),
            'series_type' => 'legacy_series',
            'skill' => is_string($taxonomy['skill'] ?? null) ? $taxonomy['skill'] : null,
            'source' => self::Source,
            'source_key' => Str::limit($sourceSet, 255, ''),
            'description' => null,
            'metadata_json' => $this->json([
                'source' => self::Source,
                'source_set' => $sourceSet,
                'taxonomy' => $seriesTaxonomy,
            ]),
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    private function subjectId(string $name): string
    {
        return $this->subjectIds[$name] ??= $this->uuid('question-subject', $name);
    }

    private function nullableLevelId(mixed $name): ?string
    {
        return is_string($name) && $name !== '' ? $this->levelId($name) : null;
    }

    private function levelId(string $name): string
    {
        return $this->levelIds[$name] ??= $this->uuid('question-level', $name);
    }

    private function nullableTopicId(string $subject, mixed $name): ?string
    {
        return is_string($name) && $name !== '' ? $this->topicId($subject, $name) : null;
    }

    private function topicId(string $subject, string $name): string
    {
        return $this->topicIds[$subject.'|'.$name] ??= $this->uuid('question-topic', "{$subject}:{$name}");
    }

    /**
     * @param  array<string, mixed>  $deck
     */
    private function flashcardModuleTitle(array $deck): string
    {
        $taxonomy = $deck['taxonomy'] ?? [];
        $level = $taxonomy['level'] ?? null;
        $topic = $taxonomy['topic'] ?? 'Unclassified';

        return trim(($level ? "{$level} " : '').$topic) ?: 'Unclassified';
    }

    /**
     * @param  array<string, mixed>  $deck
     */
    private function lessonSlug(array $deck): string
    {
        $legacyId = data_get($deck, 'legacy.old_quizlet_id');
        $base = Str::slug((string) data_get($deck, 'lesson.title', ''));

        return ($base !== '' ? $base : 'legacy-flashcards').'-'.$legacyId;
    }

    private function code(string $value): string
    {
        $slug = Str::slug($value, '_');

        if ($slug === '') {
            $slug = substr(hash('sha1', $value), 0, 12);
        }

        return Str::upper($slug);
    }

    private function topicCode(string $subject, string $topic): string
    {
        return Str::limit($this->code($subject).'_'.$this->code($topic), 100, '');
    }

    private function levelOrder(string $level): int
    {
        return match ($level) {
            'N5' => 10,
            'N4' => 20,
            'N3' => 30,
            'N2' => 40,
            'N1' => 50,
            default => 900,
        };
    }

    private function uuid(string $namespace, string $key): string
    {
        return Uuid7::forSeed('legacy-cosmos-'.$namespace, $key);
    }

    private function json(mixed $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private function jsonOrNull(mixed $value): ?string
    {
        return $value === null ? null : $this->json($value);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function readJsonl(string $path): array
    {
        if (! is_file($path)) {
            throw new InvalidArgumentException("Missing staging file: {$path}");
        }

        $rows = [];
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new RuntimeException("Unable to open staging file: {$path}");
        }

        try {
            while (($line = fgets($handle)) !== false) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }

                $rows[] = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
            }
        } finally {
            fclose($handle);
        }

        return $rows;
    }

    private function stagingPath(string $path): string
    {
        $resolved = str_starts_with($path, '/') ? $path : base_path($path);

        if (! is_dir($resolved)) {
            throw new InvalidArgumentException("Staging path does not exist: {$resolved}");
        }

        return $resolved;
    }

    private function validateManifest(string $path): void
    {
        $manifestPath = "{$path}/manifest.json";
        if (! is_file($manifestPath)) {
            throw new InvalidArgumentException("Missing manifest: {$manifestPath}");
        }

        $manifest = json_decode(file_get_contents($manifestPath) ?: '{}', true, flags: JSON_THROW_ON_ERROR);
        if (($manifest['schema_version'] ?? null) !== 1) {
            throw new InvalidArgumentException('Unsupported Cosmos staging schema version.');
        }
    }

    private function company(string $slug): Company
    {
        $company = Company::query()->where('slug', $slug)->first();

        if (! $company instanceof Company) {
            throw new InvalidArgumentException("Company not found: {$slug}");
        }

        return $company;
    }

    /**
     * @return array<int, string>|null
     */
    private function onlySet(mixed $value): ?array
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return array_values(array_filter(array_map('trim', explode(',', $value))));
    }

    /**
     * @param  array<int, string>|null  $only
     */
    private function shouldRun(?array $only, string $step): bool
    {
        return $only === null || in_array($step, $only, true);
    }

    private function line(?Command $command, string $message): void
    {
        if ($command instanceof Command) {
            $command->line($message);
        }
    }
}
