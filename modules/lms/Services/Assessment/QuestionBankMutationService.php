<?php

namespace Modules\LMS\Services\Assessment;

use BackedEnum;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\Core\Support\CompanyContext;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Enums\QuestionType;
use Modules\LMS\Models\MediaAttachment;
use Modules\LMS\Models\QuestionBankQuestion;
use Modules\LMS\Models\QuestionLevel;
use Modules\LMS\Models\QuestionSubject;
use Modules\LMS\Models\QuestionTopic;
use Modules\LMS\Models\QuestionVersion;

class QuestionBankMutationService
{
    public function __construct(private readonly CompanyContext $companyContext) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(User $actor, array $attributes): QuestionBankQuestion
    {
        return DB::transaction(function () use ($actor, $attributes): QuestionBankQuestion {
            $question = QuestionBankQuestion::query()->create([
                ...$attributes,
                'company_id' => $this->currentCompany()->id,
                'status' => ContentStatus::Draft,
                'created_by' => $actor->id,
            ]);

            $this->syncStimulusMediaAttachments($question, $attributes['stimulus_json'] ?? null);

            return $question;
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(QuestionBankQuestion $question, array $attributes): QuestionBankQuestion
    {
        $this->ensureSameCompany($question);

        DB::transaction(function () use ($attributes, $question): void {
            $question->update($attributes);
            $this->syncStimulusMediaAttachments($question, $attributes['stimulus_json'] ?? null);
        }, 3);

        return $question->refresh();
    }

    public function publish(QuestionBankQuestion $question, User $actor): QuestionVersion
    {
        $this->ensureSameCompany($question);

        return DB::transaction(function () use ($actor, $question): QuestionVersion {
            $version = QuestionVersion::query()->create([
                'company_id' => $question->company_id,
                'question_id' => $question->id,
                'version_no' => $this->nextVersionNumber($question),
                'snapshot_json' => $this->snapshot($question),
                'created_by' => $actor->id,
                'created_at' => now(),
            ]);

            $question->update([
                'status' => ContentStatus::Published,
            ]);

            return $version;
        }, 3);
    }

    /**
     * @return array{created: int}
     */
    public function import(User $actor, UploadedFile $file): array
    {
        $rows = $this->csvRows($file);

        return DB::transaction(function () use ($actor, $rows): array {
            $created = 0;

            foreach ($rows as $row) {
                $this->create($actor, $this->questionAttributesFromImportRow($row));
                $created++;
            }

            return ['created' => $created];
        }, 3);
    }

    /**
     * @param  array{type: string, name: string, code?: string|null, description?: string|null, display_order?: int|null, subject_id?: string|null}  $attributes
     */
    public function createTaxonomy(array $attributes): QuestionSubject|QuestionLevel|QuestionTopic
    {
        $company = $this->currentCompany();
        $common = [
            'company_id' => $company->id,
            'name' => $attributes['name'],
            'code' => $attributes['code'] ?? Str::upper(Str::slug($attributes['name'], '_')),
            'description' => $attributes['description'] ?? null,
            'display_order' => $attributes['display_order'] ?? 0,
        ];

        if ($attributes['type'] === 'subject') {
            return QuestionSubject::query()->create($common);
        }

        if ($attributes['type'] === 'level') {
            return QuestionLevel::query()->create($common);
        }

        abort_unless(isset($attributes['subject_id']), 422);

        return QuestionTopic::query()->create([
            ...$common,
            'subject_id' => $attributes['subject_id'],
        ]);
    }

    /**
     * @return list<array<string, string>>
     */
    private function csvRows(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        abort_unless($handle !== false, 422);

        $headers = fgetcsv($handle);
        abort_unless(is_array($headers), 422);
        $headers = array_map(static fn (mixed $header): string => trim((string) $header), $headers);
        abort_unless(in_array('prompt_md', $headers, true) && in_array('question_type', $headers, true), 422);

        $rows = [];

        while (($values = fgetcsv($handle)) !== false) {
            if ($values === [null]) {
                continue;
            }

            $row = [];

            foreach ($headers as $index => $header) {
                $row[$header] = trim((string) ($values[$index] ?? ''));
            }

            if (($row['prompt_md'] ?? '') !== '') {
                $rows[] = $row;
            }
        }

        fclose($handle);

        return $rows;
    }

    /**
     * @param  array<string, string>  $row
     * @return array<string, mixed>
     */
    private function questionAttributesFromImportRow(array $row): array
    {
        $company = $this->currentCompany();
        $questionType = $row['question_type'] ?? QuestionType::SingleChoice->value;
        abort_unless(in_array($questionType, QuestionType::values(), true), 422);

        $subject = $this->taxonomyByName(QuestionSubject::class, $company, $row['subject'] ?? null);
        $level = $this->taxonomyByName(QuestionLevel::class, $company, $row['level'] ?? null);
        $topic = $subject instanceof QuestionSubject
            ? $this->topicByName($company, $subject, $row['topic'] ?? null)
            : null;

        return [
            'subject_id' => $subject?->id,
            'level_id' => $level?->id,
            'topic_id' => $topic?->id,
            'question_type' => $questionType,
            'prompt_md' => $row['prompt_md'],
            'choices_json' => $this->jsonRowValue($row['choices_json'] ?? null, []),
            'correct_answer_json' => $this->jsonRowValue($row['correct_answer_json'] ?? null),
            'answer_schema_json' => $this->jsonRowValue($row['answer_schema_json'] ?? null),
            'explanation_md' => $row['explanation_md'] ?? null,
            'points' => ($row['points'] ?? '') !== '' ? $row['points'] : 1,
            'difficulty' => ($row['difficulty'] ?? '') !== '' ? $row['difficulty'] : null,
            'grading_method' => ($row['grading_method'] ?? '') !== '' ? $row['grading_method'] : 'auto',
            'metadata_json' => $this->jsonRowValue($row['metadata_json'] ?? null, []),
            'visibility' => ($row['visibility'] ?? '') !== '' ? $row['visibility'] : 'company',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(QuestionBankQuestion $question): array
    {
        return [
            'id' => $question->id,
            'question_type' => $this->enumValue($question->getAttribute('question_type')),
            'prompt_md' => $question->prompt_md,
            'stimulus_json' => $question->stimulus_json,
            'choices_json' => $question->choices_json,
            'correct_answer_json' => $question->correct_answer_json,
            'answer_schema_json' => $question->answer_schema_json,
            'explanation_md' => $question->explanation_md,
            'points' => $question->points,
            'difficulty' => $question->difficulty,
            'grading_method' => $question->grading_method,
            'metadata_json' => $question->metadata_json,
        ];
    }

    private function nextVersionNumber(QuestionBankQuestion $question): int
    {
        return (int) QuestionVersion::query()
            ->where('question_id', $question->id)
            ->max('version_no') + 1;
    }

    private function currentCompany(): Company
    {
        $company = $this->companyContext->company();

        abort_unless($company instanceof Company, 403);

        return $company;
    }

    private function ensureSameCompany(QuestionBankQuestion $question): void
    {
        abort_unless($question->company_id === $this->companyContext->id(), 404);
    }

    private function syncStimulusMediaAttachments(QuestionBankQuestion $question, mixed $stimulus): void
    {
        $mediaAssetIds = $this->stimulusMediaAssetIds($stimulus);

        MediaAttachment::query()
            ->where('company_id', $question->company_id)
            ->where('attachable_type', QuestionBankQuestion::class)
            ->where('attachable_id', $question->id)
            ->where('purpose', 'question_stimulus')
            ->when(
                $mediaAssetIds !== [],
                fn ($query) => $query->whereNotIn('media_asset_id', $mediaAssetIds),
            )
            ->delete();

        foreach ($mediaAssetIds as $displayOrder => $mediaAssetId) {
            MediaAttachment::query()->updateOrCreate(
                [
                    'company_id' => $question->company_id,
                    'media_asset_id' => $mediaAssetId,
                    'attachable_type' => QuestionBankQuestion::class,
                    'attachable_id' => $question->id,
                    'purpose' => 'question_stimulus',
                ],
                [
                    'display_order' => $displayOrder + 1,
                ],
            );
        }
    }

    /**
     * @return list<string>
     */
    private function stimulusMediaAssetIds(mixed $stimulus): array
    {
        if (! is_array($stimulus)) {
            return [];
        }

        $media = $stimulus['media'] ?? [];

        if (! is_array($media)) {
            return [];
        }

        return array_values(collect($media)
            ->filter(fn (mixed $item): bool => is_array($item))
            ->map(fn (array $item): mixed => $item['media_asset_id'] ?? null)
            ->filter(fn (mixed $id): bool => is_string($id) && $id !== '')
            ->unique()
            ->values()
            ->all());
    }

    private function enumValue(mixed $value): mixed
    {
        return $value instanceof BackedEnum ? $value->value : $value;
    }

    /**
     * @param  class-string<QuestionSubject|QuestionLevel>  $model
     */
    private function taxonomyByName(string $model, Company $company, ?string $name): QuestionSubject|QuestionLevel|null
    {
        if ($name === null || trim($name) === '') {
            return null;
        }

        return $model::query()->firstOrCreate(
            ['company_id' => $company->id, 'name' => trim($name)],
            ['code' => Str::upper(Str::slug($name, '_')), 'display_order' => 0],
        );
    }

    private function topicByName(Company $company, QuestionSubject $subject, ?string $name): ?QuestionTopic
    {
        if ($name === null || trim($name) === '') {
            return null;
        }

        return QuestionTopic::query()->firstOrCreate(
            ['company_id' => $company->id, 'subject_id' => $subject->id, 'name' => trim($name)],
            ['code' => Str::upper(Str::slug($name, '_')), 'display_order' => 0],
        );
    }

    private function jsonRowValue(?string $value, mixed $default = null): mixed
    {
        if ($value === null || trim($value) === '') {
            return $default;
        }

        $decoded = json_decode($value, true);

        abort_unless(json_last_error() === JSON_ERROR_NONE, 422);

        return $decoded;
    }
}
