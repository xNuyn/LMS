<?php

namespace Modules\LMS\Services\Assessment;

use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Core\Models\User;
use Modules\Core\Support\CompanyContext;
use Modules\Core\Support\Date\DateFormatter;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Enums\QuestionType;
use Modules\LMS\Models\ContentSeries;
use Modules\LMS\Models\MediaAsset;
use Modules\LMS\Models\QuestionBankQuestion;
use Modules\LMS\Models\QuestionLevel;
use Modules\LMS\Models\QuestionSubject;
use Modules\LMS\Models\QuestionTopic;
use Modules\LMS\Models\QuestionVersion;

class QuestionBankPageService
{
    public function __construct(
        private readonly CompanyContext $companyContext,
        private readonly DateFormatter $dates,
    ) {}

    /**
     * @param  array{q: string, status: string, questionType: string, subjectId: string, levelId: string, topicId: string, seriesId: string, perPage: int}  $filters
     * @return array<string, mixed>
     */
    public function indexPage(User $actor, array $filters): array
    {
        $paginator = $this->filteredQuery($filters)
            ->with(['subject:id,name', 'level:id,name', 'topic:id,name'])
            ->withCount('versions')
            ->latest('updated_at')
            ->paginate($filters['perPage'])
            ->withQueryString();

        return [
            'questions' => $this->serializePaginator($paginator, $actor),
            'filters' => $filters,
            'options' => $this->options(),
            'can' => $this->pagePermissions($actor),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function createPage(User $actor): array
    {
        return [
            'defaults' => $this->defaults(),
            'options' => $this->options(),
            'can' => $this->pagePermissions($actor),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function importPage(User $actor): array
    {
        return [
            'requiredHeaders' => ['prompt_md', 'question_type'],
            'optionalHeaders' => ['points', 'difficulty', 'grading_method', 'visibility', 'subject', 'level', 'topic'],
            'options' => $this->options(),
            'can' => $this->pagePermissions($actor),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function taxonomyPage(User $actor): array
    {
        return [
            'taxonomy' => [
                'subjects' => QuestionSubject::query()
                    ->where('company_id', $this->companyContext->id())
                    ->withCount('questions')
                    ->orderBy('display_order')
                    ->get()
                    ->map(fn (QuestionSubject $subject): array => [
                        'id' => $subject->id,
                        'name' => $subject->name,
                        'code' => $subject->code,
                        'description' => $subject->description,
                        'displayOrder' => $subject->display_order,
                        'questionsCount' => $subject->getAttributes()['questions_count'] ?? 0,
                    ])
                    ->values()
                    ->all(),
                'levels' => QuestionLevel::query()
                    ->where('company_id', $this->companyContext->id())
                    ->withCount('questions')
                    ->orderBy('display_order')
                    ->get()
                    ->map(fn (QuestionLevel $level): array => [
                        'id' => $level->id,
                        'name' => $level->name,
                        'code' => $level->code,
                        'description' => $level->description,
                        'displayOrder' => $level->display_order,
                        'questionsCount' => $level->getAttributes()['questions_count'] ?? 0,
                    ])
                    ->values()
                    ->all(),
                'topics' => QuestionTopic::query()
                    ->where('company_id', $this->companyContext->id())
                    ->with(['subject:id,name'])
                    ->withCount('questions')
                    ->orderBy('display_order')
                    ->get()
                    ->map(fn (QuestionTopic $topic): array => [
                        'id' => $topic->id,
                        'subjectId' => $topic->subject_id,
                        'subjectName' => $topic->subject?->name,
                        'name' => $topic->name,
                        'code' => $topic->code,
                        'description' => $topic->description,
                        'displayOrder' => $topic->display_order,
                        'questionsCount' => $topic->getAttributes()['questions_count'] ?? 0,
                    ])
                    ->values()
                    ->all(),
            ],
            'options' => $this->options(),
            'can' => $this->pagePermissions($actor),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function showPage(User $actor, QuestionBankQuestion $question): array
    {
        $this->ensureSameCompany($question);
        $question->load(['subject', 'level', 'topic', 'versions']);

        return [
            'question' => $this->serializeQuestion($question, $actor),
            'options' => $this->options(),
            'can' => [
                ...$this->pagePermissions($actor),
                'updateThisQuestion' => $actor->can('update', $question),
                'publishThisQuestion' => $actor->can('publish', $question),
            ],
        ];
    }

    /**
     * @param  array{from?: string|null, to?: string|null}  $filters
     * @return array<string, mixed>
     */
    public function comparePage(User $actor, QuestionBankQuestion $question, array $filters): array
    {
        $this->ensureSameCompany($question);
        $question->load(['versions' => fn ($query) => $query->orderBy('version_no')]);

        $versions = $question->versions;
        $from = $versions->firstWhere('id', $filters['from'] ?? null) ?? $versions->first();
        $to = $versions->firstWhere('id', $filters['to'] ?? null) ?? $versions->last();

        abort_unless($from instanceof QuestionVersion && $to instanceof QuestionVersion, 404);

        return [
            'question' => $this->serializeQuestion($question, $actor),
            'versions' => $versions->map(fn (QuestionVersion $version): array => [
                'id' => $version->id,
                'versionNo' => $version->version_no,
                'createdAt' => $this->dates->iso($version->created_at),
            ])->values()->all(),
            'comparison' => [
                'from' => $this->serializeVersionForComparison($from),
                'to' => $this->serializeVersionForComparison($to),
                'changedKeys' => $this->changedSnapshotKeys($from, $to),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function editPage(User $actor, QuestionBankQuestion $question): array
    {
        return [
            ...$this->showPage($actor, $question),
            'defaults' => $this->formDefaults($question),
        ];
    }

    /**
     * @param  array{q: string, status: string, questionType: string, subjectId: string, levelId: string, topicId: string, seriesId: string, perPage: int}  $filters
     * @return Builder<QuestionBankQuestion>
     */
    private function filteredQuery(array $filters): Builder
    {
        return QuestionBankQuestion::query()
            ->forCurrentCompany()
            ->when($filters['q'] !== '', fn (Builder $query) => $query->where('prompt_md', 'like', "%{$filters['q']}%"))
            ->when($filters['status'] !== 'all', fn (Builder $query) => $query->where('status', $filters['status']))
            ->when($filters['questionType'] !== 'all', fn (Builder $query) => $query->where('question_type', $filters['questionType']))
            ->when($filters['subjectId'] !== 'all', fn (Builder $query) => $query->where('subject_id', $filters['subjectId']))
            ->when($filters['levelId'] !== 'all', fn (Builder $query) => $query->where('level_id', $filters['levelId']))
            ->when($filters['topicId'] !== 'all', fn (Builder $query) => $query->where('topic_id', $filters['topicId']))
            ->when($filters['seriesId'] !== 'all', fn (Builder $query) => $query->whereHas(
                'quizItems.quiz.contentSeries',
                fn (Builder $query) => $query->where('lms_content_series.id', $filters['seriesId']),
            ));
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        $companyId = $this->companyContext->id();

        return [
            'questionTypes' => collect(QuestionType::cases())->map(fn (QuestionType $type): array => [
                'value' => $type->value,
                'label' => str($type->value)->replace('_', ' ')->title()->toString(),
            ])->values()->all(),
            'statuses' => collect(ContentStatus::cases())->map(fn (ContentStatus $status): array => [
                'value' => $status->value,
                'label' => str($status->value)->replace('_', ' ')->title()->toString(),
            ])->values()->all(),
            'difficulties' => collect($this->difficultyOptions())->map(fn (string $difficulty): array => [
                'value' => $difficulty,
                'label' => (string) __("lms::question-bank/create.form.difficulty_options.{$difficulty}"),
            ])->values()->all(),
            'mediaAssets' => MediaAsset::query()
                ->where('company_id', $companyId)
                ->whereIn('asset_type', ['image', 'audio', 'video'])
                ->latest('updated_at')
                ->limit(50)
                ->get()
                ->map(fn (MediaAsset $asset): array => [
                    'id' => $asset->id,
                    'title' => $asset->title,
                    'originalName' => $asset->original_name,
                    'mimeType' => $asset->mime_type,
                    'assetType' => $asset->asset_type,
                    'previewUrl' => route('lms.media.preview', $asset),
                ])
                ->values()
                ->all(),
            'subjects' => QuestionSubject::query()->where('company_id', $companyId)->orderBy('display_order')->get(['id', 'name'])->map(fn (QuestionSubject $subject): array => [
                'value' => $subject->id,
                'label' => $subject->name,
            ])->values()->all(),
            'levels' => QuestionLevel::query()->where('company_id', $companyId)->orderBy('display_order')->get(['id', 'name'])->map(fn (QuestionLevel $level): array => [
                'value' => $level->id,
                'label' => $level->name,
            ])->values()->all(),
            'topics' => QuestionTopic::query()->where('company_id', $companyId)->orderBy('display_order')->get(['id', 'name'])->map(fn (QuestionTopic $topic): array => [
                'value' => $topic->id,
                'label' => $topic->name,
            ])->values()->all(),
            'series' => ContentSeries::query()->where('company_id', $companyId)->whereHas('quizzes')->orderBy('name')->get(['id', 'name'])->map(fn (ContentSeries $series): array => [
                'value' => $series->id,
                'label' => $series->name,
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function defaults(): array
    {
        return [
            'subject_id' => '',
            'level_id' => '',
            'topic_id' => '',
            'parent_question_id' => '',
            'question_type' => QuestionType::SingleChoice->value,
            'prompt_md' => '',
            'stimulus_json' => null,
            'choices_json' => [],
            'correct_answer_json' => null,
            'answer_schema_json' => null,
            'explanation_md' => '',
            'points' => 1,
            'difficulty' => 'easy',
            'grading_method' => 'auto',
            'metadata_json' => [],
            'visibility' => 'private',
        ];
    }

    /**
     * @return list<string>
     */
    private function difficultyOptions(): array
    {
        return ['easy', 'medium', 'hard'];
    }

    /**
     * @return array<string, mixed>
     */
    private function formDefaults(QuestionBankQuestion $question): array
    {
        return [
            ...$this->defaults(),
            ...$question->only([
                'subject_id',
                'level_id',
                'topic_id',
                'parent_question_id',
                'prompt_md',
                'stimulus_json',
                'choices_json',
                'correct_answer_json',
                'answer_schema_json',
                'explanation_md',
                'points',
                'difficulty',
                'grading_method',
                'metadata_json',
                'visibility',
            ]),
            'question_type' => $this->enumValue($question->question_type),
        ];
    }

    /**
     * @return array<string, bool>
     */
    private function pagePermissions(User $actor): array
    {
        return [
            'viewQuestions' => $actor->can('viewAny', QuestionBankQuestion::class),
            'createQuestion' => $actor->can('create', QuestionBankQuestion::class),
        ];
    }

    /**
     * @param  LengthAwarePaginator<int, QuestionBankQuestion>  $paginator
     * @return array<string, mixed>
     */
    private function serializePaginator(LengthAwarePaginator $paginator, User $actor): array
    {
        return [
            'data' => $paginator->getCollection()->map(fn (QuestionBankQuestion $question): array => $this->serializeQuestion($question, $actor))->values()->all(),
            'meta' => [
                'currentPage' => $paginator->currentPage(),
                'lastPage' => $paginator->lastPage(),
                'perPage' => $paginator->perPage(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
                'total' => $paginator->total(),
            ],
            'links' => [
                'previous' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeQuestion(QuestionBankQuestion $question, User $actor): array
    {
        return [
            'id' => $question->id,
            'questionType' => $this->enumValue($question->question_type),
            'promptMd' => $question->prompt_md,
            'stimulus' => $question->stimulus_json,
            'subject' => $question->subject?->name,
            'level' => $question->level?->name,
            'topic' => $question->topic?->name,
            'points' => $question->points,
            'difficulty' => $question->difficulty,
            'status' => $this->enumValue($question->status),
            'visibility' => $question->visibility,
            'versionsCount' => $question->getAttributes()['versions_count'] ?? $question->versions->count(),
            'versions' => $question->relationLoaded('versions')
                ? $question->versions->map(fn (QuestionVersion $version): array => [
                    'id' => $version->id,
                    'versionNo' => $version->version_no,
                    'snapshot' => $version->snapshot_json,
                    'createdAt' => $this->dates->iso($version->created_at),
                    'can' => [
                        'view' => $actor->can('view', $version),
                    ],
                ])->values()->all()
                : [],
            'updatedAt' => $this->dates->iso($question->updated_at),
            'can' => [
                'view' => $actor->can('view', $question),
                'update' => $actor->can('update', $question),
                'publish' => $actor->can('publish', $question),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeVersionForComparison(QuestionVersion $version): array
    {
        return [
            'id' => $version->id,
            'versionNo' => $version->version_no,
            'snapshot' => $version->snapshot_json,
            'createdAt' => $this->dates->iso($version->created_at),
        ];
    }

    /**
     * @return list<string>
     */
    private function changedSnapshotKeys(QuestionVersion $from, QuestionVersion $to): array
    {
        $left = $this->snapshotArray($from->snapshot_json);
        $right = $this->snapshotArray($to->snapshot_json);

        $changed = [];

        foreach (array_unique([...array_keys($left), ...array_keys($right)]) as $key) {
            if (($left[$key] ?? null) !== ($right[$key] ?? null)) {
                $changed[] = (string) $key;
            }
        }

        sort($changed);

        return $changed;
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshotArray(mixed $snapshot): array
    {
        if (! is_array($snapshot)) {
            return [];
        }

        /** @var array<string, mixed> $snapshot */
        return $snapshot;
    }

    private function ensureSameCompany(QuestionBankQuestion $question): void
    {
        abort_unless($question->company_id === $this->companyContext->id(), 404);
    }

    private function enumValue(mixed $value): mixed
    {
        return $value instanceof BackedEnum ? $value->value : $value;
    }
}
