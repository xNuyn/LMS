<?php

namespace Modules\LMS\Services\Assessment;

use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Modules\Core\Models\User;
use Modules\Core\Support\CompanyContext;
use Modules\Core\Support\Date\DateFormatter;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Enums\QuestionType;
use Modules\LMS\Enums\QuizAttemptStatus;
use Modules\LMS\Enums\QuizQuestionItemType;
use Modules\LMS\Enums\QuizType;
use Modules\LMS\Models\ContentSeries;
use Modules\LMS\Models\QuestionBankQuestion;
use Modules\LMS\Models\QuestionLevel;
use Modules\LMS\Models\QuestionSubject;
use Modules\LMS\Models\QuestionTopic;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\QuizAttempt;
use Modules\LMS\Models\QuizQuestionItem;
use Modules\LMS\Models\QuizSection;
use Modules\LMS\Models\QuizVersion;

class QuizPageService
{
    public function __construct(
        private readonly CompanyContext $companyContext,
        private readonly DateFormatter $dates,
        private readonly QuizPublishService $quizPublisher,
    ) {}

    /**
     * @param  array{q: string, status: string, quizType: string, seriesId: string, visibility: string, structure: string, perPage: int}  $filters
     * @return array<string, mixed>
     */
    public function indexPage(User $actor, array $filters): array
    {
        $paginator = $this->filteredQuery($filters)
            ->with(['contentSeries' => fn ($query) => $query->wherePivot('is_primary', true)->orderBy('name')])
            ->withCount($this->quizCountRelations())
            ->latest('updated_at')
            ->paginate($filters['perPage'])
            ->withQueryString();

        return [
            'quizzes' => $this->serializePaginator($paginator, $actor),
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
            'options' => $this->formOptions(),
            'can' => $this->pagePermissions($actor),
        ];
    }

    /**
     * @param  array{q: string, questionType: string, subjectId: string, levelId: string, topicId: string, seriesId: string, page: int, perPage: int}  $questionPickerFilters
     * @return array<string, mixed>
     */
    public function showPage(User $actor, Quiz $quiz, array $questionPickerFilters): array
    {
        $this->ensureSameCompany($quiz);
        $quiz->load([
            'settings',
            'contentSeries' => fn ($query) => $query->wherePivot('is_primary', true)->orderBy('name'),
            'sections' => fn ($query) => $query->orderBy('display_order'),
            'items' => fn ($query) => $query->with(['question', 'questionVersion'])->orderBy('section_id')->orderBy('display_order'),
            'versions' => fn ($query) => $query->with('creator')->withCount('lessonBindings'),
            'attempts' => fn ($query) => $query
                ->with(['learner', 'classroom', 'assignment', 'assignmentGrade'])
                ->withCount('answers')
                ->latest('started_at')
                ->limit(5),
        ])->loadCount([
            ...$this->quizCountRelations(),
            'attempts',
            'attempts as in_progress_attempts_count' => fn (Builder $query) => $query->where('status', QuizAttemptStatus::InProgress),
            'attempts as submitted_attempts_count' => fn (Builder $query) => $query->where('status', QuizAttemptStatus::Submitted),
            'attempts as graded_attempts_count' => fn (Builder $query) => $query->where('status', QuizAttemptStatus::Graded),
            'attempts as expired_attempts_count' => fn (Builder $query) => $query->where('status', QuizAttemptStatus::Expired),
        ]);

        return [
            'quiz' => $this->serializeQuizDetail($quiz, $actor),
            'options' => $this->options(),
            'questionPicker' => $this->questionPicker($quiz, $questionPickerFilters),
            'can' => [
                ...$this->pagePermissions($actor),
                'updateThisQuiz' => $actor->can('update', $quiz),
                'publishThisQuiz' => $actor->can('publish', $quiz),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function editPage(User $actor, Quiz $quiz): array
    {
        $this->ensureSameCompany($quiz);
        $quiz->load([
            'settings',
            'contentSeries' => fn ($query) => $query->wherePivot('is_primary', true)->orderBy('name'),
        ])->loadCount($this->quizCountRelations());

        return [
            'quiz' => $this->serializeQuizSummary($quiz, $actor),
            'defaults' => $this->formDefaults($quiz),
            'options' => $this->formOptions($quiz),
            'can' => [
                ...$this->pagePermissions($actor),
                'updateThisQuiz' => $actor->can('update', $quiz),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function previewPage(User $actor, Quiz $quiz): array
    {
        $this->ensureSameCompany($quiz);
        $quiz->load([
            'settings',
            'sections' => fn ($query) => $query->orderBy('display_order'),
            'items' => fn ($query) => $query->with(['question', 'questionVersion'])->orderBy('section_id')->orderBy('display_order'),
            'versions' => fn ($query) => $query->with('creator')->withCount('lessonBindings'),
        ])
            ->loadCount($this->quizCountRelations());

        return [
            'quiz' => $this->serializeQuizDetail($quiz, $actor),
            'preview' => true,
            'previewQuiz' => $this->serializePreviewQuiz($quiz),
            'previewState' => $this->serializePreviewState($quiz),
            'can' => [
                ...$this->pagePermissions($actor),
                'updateThisQuiz' => $actor->can('update', $quiz),
                'publishThisQuiz' => $actor->can('publish', $quiz),
            ],
        ];
    }

    /**
     * @param  array{q: string, status: string, quizType: string, seriesId: string, visibility: string, structure: string, perPage: int}  $filters
     * @return Builder<Quiz>
     */
    private function filteredQuery(array $filters): Builder
    {
        return Quiz::query()
            ->forCurrentCompany()
            ->when($filters['q'] !== '', fn (Builder $query) => $query->where(function (Builder $query) use ($filters): void {
                $query
                    ->where('title', 'like', "%{$filters['q']}%")
                    ->orWhere('description', 'like', "%{$filters['q']}%")
                    ->orWhereHas('contentSeries', fn (Builder $query) => $query->where('lms_content_series.name', 'like', "%{$filters['q']}%"));
            }))
            ->when($filters['status'] !== 'all', fn (Builder $query) => $query->where('status', $filters['status']))
            ->when($filters['quizType'] !== 'all', fn (Builder $query) => $query->where('quiz_type', $filters['quizType']))
            ->when($filters['visibility'] !== 'all', fn (Builder $query) => $query->where('visibility', $filters['visibility']))
            ->when($filters['seriesId'] !== 'all', fn (Builder $query) => $query->whereHas(
                'contentSeries',
                fn (Builder $query) => $query->where('lms_content_series.id', $filters['seriesId']),
            ))
            ->when($filters['structure'] === 'has_items', fn (Builder $query) => $query->has('items'))
            ->when($filters['structure'] === 'missing_items', fn (Builder $query) => $query->doesntHave('items'))
            ->when($filters['structure'] === 'has_sections', fn (Builder $query) => $query->has('sections'))
            ->when($filters['structure'] === 'missing_sections', fn (Builder $query) => $query->doesntHave('sections'))
            ->when($filters['structure'] === 'has_versions', fn (Builder $query) => $query->has('versions'))
            ->when($filters['structure'] === 'missing_versions', fn (Builder $query) => $query->doesntHave('versions'));
    }

    /**
     * @return array<int|string, string|\Closure(Builder<QuizQuestionItem>): Builder<QuizQuestionItem>>
     */
    private function quizCountRelations(): array
    {
        return [
            'sections',
            'items',
            'items as fixed_items_count' => fn (Builder $query): Builder => $query->where('item_type', QuizQuestionItemType::FixedQuestion->value),
            'versions',
        ];
    }

    /**
     * @param  array{q: string, questionType: string, subjectId: string, levelId: string, topicId: string, seriesId: string, page: int, perPage: int}  $filters
     * @return array<string, mixed>
     */
    private function questionPicker(Quiz $quiz, array $filters): array
    {
        $existingQuestionIds = array_values(QuizQuestionItem::query()
            ->where('company_id', $quiz->company_id)
            ->where('quiz_id', $quiz->id)
            ->whereNotNull('question_id')
            ->pluck('question_id')
            ->map(fn (mixed $questionId): ?string => $questionId === null ? null : (string) $questionId)
            ->all());

        $paginator = $this->questionPickerQuery($filters)
            ->with(['subject:id,name', 'level:id,name', 'topic:id,name', 'quizItems.quiz.contentSeries'])
            ->withCount('versions')
            ->latest('updated_at')
            ->paginate($filters['perPage'], ['*'], 'picker_page', $filters['page'])
            ->withQueryString();

        return [
            'questions' => $this->serializeQuestionPickerPaginator($paginator, $existingQuestionIds),
            'filters' => $filters,
            'options' => $this->questionPickerOptions(
                $filters['seriesId'] === 'all' ? '' : $filters['seriesId'],
                $filters['topicId'] === 'all' ? '' : $filters['topicId'],
            ),
        ];
    }

    /**
     * @param  array{q: string, questionType: string, subjectId: string, levelId: string, topicId: string, seriesId: string, page: int, perPage: int}  $filters
     * @return Builder<QuestionBankQuestion>
     */
    private function questionPickerQuery(array $filters): Builder
    {
        return QuestionBankQuestion::query()
            ->forCurrentCompany()
            ->where('status', ContentStatus::Published)
            ->has('versions')
            ->when($filters['q'] !== '', fn (Builder $query) => $query->where('prompt_md', 'like', "%{$filters['q']}%"))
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
     * @param  LengthAwarePaginator<int, QuestionBankQuestion>  $paginator
     * @param  list<string|null>  $existingQuestionIds
     * @return array<string, mixed>
     */
    private function serializeQuestionPickerPaginator(LengthAwarePaginator $paginator, array $existingQuestionIds): array
    {
        $existingQuestionIds = array_fill_keys(array_filter($existingQuestionIds), true);

        return [
            'data' => $paginator->getCollection()
                ->map(fn (QuestionBankQuestion $question): array => $this->serializeQuestionPickerRow($question, $existingQuestionIds))
                ->values()
                ->all(),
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
     * @param  array<string, true>  $existingQuestionIds
     * @return array<string, mixed>
     */
    private function serializeQuestionPickerRow(QuestionBankQuestion $question, array $existingQuestionIds): array
    {
        $seriesNames = $question->quizItems
            ->flatMap(fn (QuizQuestionItem $item) => $item->quiz->contentSeries ?? collect())
            ->pluck('name')
            ->unique()
            ->sort()
            ->values()
            ->all();

        return [
            'id' => $question->id,
            'promptMd' => $question->prompt_md,
            'questionType' => $this->enumValue($question->question_type),
            'points' => $question->points,
            'difficulty' => $question->difficulty,
            'subject' => $question->subject?->name,
            'level' => $question->level?->name,
            'topic' => $question->topic?->name,
            'seriesNames' => $seriesNames,
            'versionsCount' => $question->getAttributes()['versions_count'] ?? $question->versions->count(),
            'alreadyInQuiz' => isset($existingQuestionIds[$question->id]),
            'updatedAt' => $this->dates->iso($question->updated_at),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function questionPickerOptions(string $selectedSeriesId = '', string $selectedTopicId = ''): array
    {
        $companyId = $this->companyContext->id();

        return [
            'questionTypes' => collect(QuestionType::cases())->map(fn (QuestionType $type): array => [
                'value' => $type->value,
                'label' => str($type->value)->replace('_', ' ')->title()->toString(),
            ])->values()->all(),
            'subjects' => QuestionSubject::query()
                ->where('company_id', $companyId)
                ->orderBy('display_order')
                ->get(['id', 'name'])
                ->map(fn (QuestionSubject $subject): array => [
                    'value' => $subject->id,
                    'label' => $subject->name,
                ])
                ->values()
                ->all(),
            'levels' => QuestionLevel::query()
                ->where('company_id', $companyId)
                ->orderBy('display_order')
                ->get(['id', 'name'])
                ->map(fn (QuestionLevel $level): array => [
                    'value' => $level->id,
                    'label' => $level->name,
                ])
                ->values()
                ->all(),
            'topics' => $this->initialTopicOptions($selectedTopicId),
            'series' => $this->initialSeriesOptions($selectedSeriesId),
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function initialTopicOptions(string $selectedTopicId = ''): array
    {
        $topics = QuestionTopic::query()
            ->forCurrentCompany()
            ->orderBy('display_order')
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'display_order']);

        if ($selectedTopicId !== '' && $topics->doesntContain('id', $selectedTopicId)) {
            $selectedTopic = QuestionTopic::query()
                ->forCurrentCompany()
                ->whereKey($selectedTopicId)
                ->first(['id', 'name', 'display_order']);

            if ($selectedTopic instanceof QuestionTopic) {
                $topics->push($selectedTopic);
            }
        }

        return array_values($topics
            ->sortBy([
                ['display_order', 'asc'],
                ['name', 'asc'],
            ])
            ->map(fn (QuestionTopic $topic): array => [
                'value' => $topic->id,
                'label' => $topic->name,
            ])
            ->all());
    }

    /**
     * @param  list<array{value: string, label: string}>|null  $seriesOptions
     * @return array<string, mixed>
     */
    private function options(?array $seriesOptions = null): array
    {
        return [
            'quizTypes' => collect(QuizType::cases())->map(fn (QuizType $type): array => [
                'value' => $type->value,
                'label' => str($type->value)->replace('_', ' ')->title()->toString(),
            ])->values()->all(),
            'statuses' => collect(ContentStatus::cases())->map(fn (ContentStatus $status): array => [
                'value' => $status->value,
                'label' => str($status->value)->replace('_', ' ')->title()->toString(),
            ])->values()->all(),
            'series' => $seriesOptions ?? ContentSeries::query()
                ->forCurrentCompany()
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (ContentSeries $series): array => [
                    'value' => $series->id,
                    'label' => $series->name,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(?Quiz $quiz = null): array
    {
        return $this->options($this->initialSeriesOptions($quiz instanceof Quiz ? $this->primarySeriesId($quiz) : ''));
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function initialSeriesOptions(string $selectedSeriesId = ''): array
    {
        $series = ContentSeries::query()
            ->forCurrentCompany()
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name']);

        if ($selectedSeriesId !== '' && $series->doesntContain('id', $selectedSeriesId)) {
            $selectedSeries = ContentSeries::query()
                ->forCurrentCompany()
                ->whereKey($selectedSeriesId)
                ->first(['id', 'name']);

            if ($selectedSeries instanceof ContentSeries) {
                $series->push($selectedSeries);
            }
        }

        return array_values($series
            ->sortBy('name')
            ->map(fn (ContentSeries $series): array => [
                'value' => $series->id,
                'label' => $series->name,
            ])
            ->all());
    }

    /**
     * @return array<string, mixed>
     */
    private function defaults(): array
    {
        return [
            'title' => '',
            'description' => '',
            'quiz_type' => QuizType::Checkpoint->value,
            'series_id' => '',
            'visibility' => 'private',
            'time_limit_minutes' => '',
            'attempt_limit' => '',
            'available_from' => '',
            'available_until' => '',
            'shuffle_questions' => false,
            'shuffle_choices' => false,
            'randomize_sections' => false,
            'pass_score' => '',
            'grading_mode' => 'auto',
            'question_selection_mode' => 'fixed',
            'question_count' => '',
            'show_result_policy' => 'after_submit',
            'review_policy_json' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formDefaults(Quiz $quiz): array
    {
        $settings = $quiz->settings;
        $selectionMode = data_get($settings, 'question_selection_mode', 'fixed');
        $questionCount = $selectionMode === 'fixed'
            ? $this->fixedItemsCount($quiz)
            : data_get($settings, 'question_count');

        return [
            ...$this->defaults(),
            'title' => $quiz->title,
            'description' => $quiz->description ?? '',
            'quiz_type' => $this->enumValue($quiz->quiz_type),
            'series_id' => $this->primarySeriesId($quiz),
            'visibility' => $quiz->visibility,
            'time_limit_minutes' => data_get($settings, 'time_limit_minutes') === null ? '' : (string) data_get($settings, 'time_limit_minutes'),
            'attempt_limit' => data_get($settings, 'attempt_limit') === null ? '' : (string) data_get($settings, 'attempt_limit'),
            'shuffle_questions' => (bool) data_get($settings, 'shuffle_questions', false),
            'shuffle_choices' => (bool) data_get($settings, 'shuffle_choices', false),
            'randomize_sections' => (bool) data_get($settings, 'randomize_sections', false),
            'pass_score' => data_get($settings, 'pass_score') === null ? '' : (string) data_get($settings, 'pass_score'),
            'grading_mode' => data_get($settings, 'grading_mode', 'auto'),
            'question_selection_mode' => $selectionMode,
            'question_count' => $questionCount === null ? '' : (string) $questionCount,
            'show_result_policy' => data_get($settings, 'show_result_policy', 'after_submit'),
            'review_policy_json' => data_get($settings, 'review_policy_json', []),
        ];
    }

    private function primarySeriesId(Quiz $quiz): string
    {
        if (! $quiz->relationLoaded('contentSeries')) {
            return '';
        }

        $series = $quiz->contentSeries->first();

        return $series instanceof ContentSeries ? $series->id : '';
    }

    /**
     * @return array<string, bool>
     */
    private function pagePermissions(User $actor): array
    {
        return [
            'viewQuizzes' => $actor->can('viewAny', Quiz::class),
            'createQuiz' => $actor->can('create', Quiz::class),
        ];
    }

    /**
     * @param  LengthAwarePaginator<int, Quiz>  $paginator
     * @return array<string, mixed>
     */
    private function serializePaginator(LengthAwarePaginator $paginator, User $actor): array
    {
        return [
            'data' => $paginator->getCollection()->map(fn (Quiz $quiz): array => $this->serializeQuizSummary($quiz, $actor))->values()->all(),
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
    private function serializeQuizSummary(Quiz $quiz, User $actor): array
    {
        return [
            'id' => $quiz->id,
            'title' => $quiz->title,
            'description' => $quiz->description,
            'quizType' => $this->enumValue($quiz->quiz_type),
            'status' => $this->enumValue($quiz->status),
            'visibility' => $quiz->visibility,
            'sectionsCount' => $quiz->getAttribute('sections_count') ?? 0,
            'itemsCount' => $quiz->getAttribute('items_count') ?? 0,
            'fixedItemsCount' => $this->fixedItemsCount($quiz),
            'versionsCount' => $quiz->getAttribute('versions_count') ?? 0,
            'series' => $quiz->relationLoaded('contentSeries')
                ? $quiz->contentSeries->map(fn (ContentSeries $series): array => [
                    'value' => $series->id,
                    'label' => $series->name,
                ])->values()->all()
                : [],
            'publishedAt' => $this->dates->iso($quiz->published_at),
            'updatedAt' => $this->dates->iso($quiz->updated_at),
            'can' => [
                'view' => $actor->can('view', $quiz),
                'update' => $actor->can('update', $quiz),
                'publish' => $actor->can('publish', $quiz),
                'archive' => $actor->can('archive', $quiz),
            ],
        ];
    }

    private function fixedItemsCount(Quiz $quiz): int
    {
        $count = $quiz->getAttribute('fixed_items_count');

        if ($count !== null) {
            return (int) $count;
        }

        if ($quiz->relationLoaded('items')) {
            return $quiz->items
                ->filter(fn (QuizQuestionItem $item): bool => $this->enumValue($item->getAttribute('item_type')) === QuizQuestionItemType::FixedQuestion->value)
                ->count();
        }

        return (int) ($quiz->getAttribute('items_count') ?? 0);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function settingsForDisplay(Quiz $quiz): ?array
    {
        $settings = $quiz->settings?->toArray();

        if ($settings === null) {
            return null;
        }

        if (($settings['question_selection_mode'] ?? null) === 'fixed') {
            $settings['question_count'] = $this->fixedItemsCount($quiz);
        }

        return $settings;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeQuizDetail(Quiz $quiz, User $actor): array
    {
        return [
            ...$this->serializeQuizSummary($quiz, $actor),
            'settings' => $this->settingsForDisplay($quiz),
            'builderState' => [
                'isLocked' => $this->enumValue($quiz->status) === ContentStatus::Archived->value,
                'canEdit' => $actor->can('update', $quiz),
                'canPublish' => $actor->can('publish', $quiz),
                'missingSections' => $quiz->sections->isEmpty(),
                'missingItems' => $quiz->items->isEmpty(),
            ],
            'publishState' => $this->serializePublishState($quiz, $actor),
            'attemptState' => $this->serializeAttemptState($quiz),
            'sections' => $quiz->sections->map(fn (QuizSection $section): array => [
                'id' => $section->id,
                'title' => $section->title,
                'displayOrder' => $section->display_order,
            ])->values()->all(),
            'items' => $this->orderedQuizItems($quiz)
                ->map(function (QuizQuestionItem $item): array {
                    $question = $item->question;

                    return [
                        'id' => $item->id,
                        'sectionId' => $item->section_id,
                        'itemType' => $this->enumValue($item->item_type),
                        'displayOrder' => $item->display_order,
                        'questionId' => $item->question_id,
                        'questionPrompt' => $question?->prompt_md,
                        'questionType' => $this->enumValue($question?->getAttribute('question_type')),
                        'questionStatus' => $this->enumValue($question?->getAttribute('status')),
                        'mediaSummary' => $this->mediaSummary($question?->stimulus_json),
                        'gradingMethod' => $question?->grading_method,
                        'points' => $item->points,
                        'isRequired' => $item->is_required,
                    ];
                })->values()->all(),
            'versions' => $quiz->versions
                ->sortByDesc('version_no')
                ->map(fn (QuizVersion $version): array => [
                    'id' => $version->id,
                    'versionNo' => $version->version_no,
                    'createdAt' => $this->dates->iso($version->created_at),
                    'createdBy' => $version->creator?->name,
                    'isLatest' => $version->version_no === $quiz->versions->max('version_no'),
                    'lessonBindingsCount' => $version->getAttribute('lesson_bindings_count') ?? 0,
                    'can' => [
                        'view' => $actor->can('view', $version),
                    ],
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeAttemptState(Quiz $quiz): array
    {
        $attributes = $quiz->getAttributes();
        $attempts = $quiz->relationLoaded('attempts') ? $quiz->attempts : collect();

        return [
            'summary' => [
                'total' => (int) ($attributes['attempts_count'] ?? 0),
                'inProgress' => (int) ($attributes['in_progress_attempts_count'] ?? 0),
                'submitted' => (int) ($attributes['submitted_attempts_count'] ?? 0),
                'graded' => (int) ($attributes['graded_attempts_count'] ?? 0),
                'expired' => (int) ($attributes['expired_attempts_count'] ?? 0),
            ],
            'recent' => $attempts
                ->map(fn (QuizAttempt $attempt): array => [
                    'id' => $attempt->id,
                    'learnerName' => $attempt->learner?->name,
                    'learnerEmail' => $attempt->learner?->email,
                    'classroomName' => $attempt->classroom?->name,
                    'assignmentTitle' => $attempt->assignment?->title,
                    'attemptNo' => $attempt->attempt_no,
                    'sourceType' => $this->enumValue($attempt->getAttribute('source_type')),
                    'status' => $this->enumValue($attempt->getAttribute('status')),
                    'score' => $attempt->score,
                    'maxScore' => $attempt->max_score,
                    'answersCount' => (int) ($attempt->getAttribute('answers_count') ?? 0),
                    'startedAt' => $this->dates->iso($attempt->started_at),
                    'submittedAt' => $this->dates->iso($attempt->submitted_at),
                    'gradedAt' => $this->dates->iso($attempt->graded_at),
                    'review' => $this->attemptReviewTarget($attempt),
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array{total: int, types: list<array{type: string, count: int}>, items: list<array{type: string, title: string|null}>}
     */
    private function mediaSummary(mixed $stimulus): array
    {
        $media = data_get(is_array($stimulus) ? $stimulus : [], 'media', []);
        if (! is_array($media)) {
            return ['total' => 0, 'types' => [], 'items' => []];
        }

        $counts = [];
        $items = [];
        foreach ($media as $item) {
            if (! is_array($item)) {
                continue;
            }

            $type = $this->mediaType($item['type'] ?? null);
            $counts[$type] = ($counts[$type] ?? 0) + 1;
            $items[] = [
                'type' => $type,
                'title' => is_string($item['title'] ?? null) ? $item['title'] : null,
            ];
        }

        $orderedTypes = ['audio', 'image', 'video', 'other'];

        return [
            'total' => count($items),
            'types' => array_values(collect($orderedTypes)
                ->filter(fn (string $type): bool => isset($counts[$type]))
                ->map(fn (string $type): array => ['type' => $type, 'count' => $counts[$type]])
                ->all()),
            'items' => $items,
        ];
    }

    private function mediaType(mixed $type): string
    {
        $type = is_string($type) ? strtolower($type) : 'other';

        return in_array($type, ['audio', 'image', 'video'], true) ? $type : 'other';
    }

    /**
     * @return array{classroomId: string, gradeId: string}|null
     */
    private function attemptReviewTarget(QuizAttempt $attempt): ?array
    {
        $grade = $attempt->assignmentGrade;

        if ($grade === null || $attempt->classroom_id === null) {
            return null;
        }

        return [
            'classroomId' => $attempt->classroom_id,
            'gradeId' => $grade->id,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializePublishState(Quiz $quiz, User $actor): array
    {
        $canPublish = $actor->can('publish', $quiz);
        $blockers = [];

        if ($quiz->items->isEmpty()) {
            $blockers[] = 'missing_items';
        }

        $latestVersion = $quiz->versions->sortByDesc('version_no')->first();
        $currentSnapshot = $this->quizPublisher->snapshot($quiz);
        $hasUnpublishedChanges = ! $latestVersion instanceof QuizVersion
            || ! $this->quizPublisher->snapshotsMatch($currentSnapshot, $latestVersion->snapshot_json);
        $isDraft = $this->enumValue($quiz->status) === ContentStatus::Draft->value;
        $isPublished = $this->enumValue($quiz->status) === ContentStatus::Published->value;

        return [
            'isDraft' => $isDraft,
            'isPublished' => $isPublished,
            'canPublish' => $canPublish,
            'canPublishNow' => $canPublish && $blockers === [] && ($isDraft || $hasUnpublishedChanges),
            'blockers' => $blockers,
            'hasUnpublishedChanges' => $hasUnpublishedChanges,
            'hasVersions' => $quiz->versions->isNotEmpty(),
            'latestVersionNo' => $latestVersion?->version_no,
            'latestPublishedAt' => $this->dates->iso($latestVersion?->created_at),
            'nextVersionNo' => ((int) ($quiz->versions->max('version_no') ?? 0)) + 1,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializePreviewQuiz(Quiz $quiz): array
    {
        return [
            'quiz' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'description' => $quiz->description,
                'quiz_type' => $this->enumValue($quiz->quiz_type),
                'visibility' => $quiz->visibility,
            ],
            'settings' => $quiz->settings?->toArray(),
            'sections' => $quiz->sections
                ->map(fn (QuizSection $section): array => [
                    'id' => $section->id,
                    'title' => $section->title,
                    'display_order' => $section->display_order,
                ])
                ->values()
                ->all(),
            'items' => $this->orderedQuizItems($quiz)
                ->map(fn (QuizQuestionItem $item): array => [
                    'id' => $item->id,
                    'section_id' => $item->section_id,
                    'item_type' => $this->enumValue($item->item_type),
                    'question_id' => $item->question_id,
                    'question_version_id' => $item->question_version_id,
                    'question_snapshot' => $this->safeQuestionSnapshot($item),
                    'pool_filter_json' => $item->pool_filter_json,
                    'draw_count' => $item->draw_count,
                    'display_order' => $item->display_order,
                    'points' => $item->points,
                    'is_required' => $item->is_required,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializePreviewState(Quiz $quiz): array
    {
        $missingQuestionSnapshots = $quiz->items->contains(
            fn (QuizQuestionItem $item): bool => $this->safeQuestionSnapshot($item) === [],
        );

        return [
            'isReady' => $quiz->sections->isNotEmpty()
                && $quiz->items->isNotEmpty()
                && ! $missingQuestionSnapshots,
            'missingSections' => $quiz->sections->isEmpty(),
            'missingItems' => $quiz->items->isEmpty(),
            'missingQuestionSnapshots' => $missingQuestionSnapshots,
            'totalItems' => $quiz->items->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function safeQuestionSnapshot(QuizQuestionItem $item): array
    {
        $snapshot = $item->questionVersion?->getAttribute('snapshot_json');

        if (! is_array($snapshot)) {
            return [];
        }

        unset($snapshot['correct_answer_json'], $snapshot['explanation_md']);

        return $snapshot;
    }

    private function ensureSameCompany(Quiz $quiz): void
    {
        abort_unless($quiz->company_id === $this->companyContext->id(), 404);
    }

    /**
     * @return Collection<int, QuizQuestionItem>
     */
    private function orderedQuizItems(Quiz $quiz): Collection
    {
        return $quiz->items->sortBy(fn (QuizQuestionItem $item): string => sprintf(
            '%010d-%010d-%s',
            $item->section_id === null
                ? 999999999
                : $this->sectionDisplayOrder($quiz, $item->section_id),
            $item->display_order,
            $item->id,
        ));
    }

    private function sectionDisplayOrder(Quiz $quiz, string $sectionId): int
    {
        $section = $quiz->sections->firstWhere('id', $sectionId);

        return $section instanceof QuizSection ? (int) $section->display_order : 999999999;
    }

    private function enumValue(mixed $value): mixed
    {
        return $value instanceof BackedEnum ? $value->value : $value;
    }
}
