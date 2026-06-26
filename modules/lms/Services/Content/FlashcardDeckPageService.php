<?php

namespace Modules\LMS\Services\Content;

use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Core\Models\User;
use Modules\Core\Support\CompanyContext;
use Modules\Core\Support\Date\DateFormatter;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Models\FlashcardCard;
use Modules\LMS\Models\FlashcardDeck;
use Modules\LMS\Models\FlashcardDeckVersion;

class FlashcardDeckPageService
{
    public function __construct(
        private readonly CompanyContext $companyContext,
        private readonly DateFormatter $dates,
        private readonly FlashcardDeckPublishService $publisher,
    ) {}

    /**
     * @param  array{q: string, status: string, visibility: string, structure: string, perPage: int}  $filters
     * @return array<string, mixed>
     */
    public function indexPage(User $actor, array $filters): array
    {
        $paginator = $this->filteredQuery($filters)
            ->withCount(['cards', 'versions'])
            ->latest('updated_at')
            ->paginate($filters['perPage'])
            ->withQueryString();

        return [
            'decks' => $this->serializePaginator($paginator, $actor),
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
    public function editPage(User $actor, FlashcardDeck $deck): array
    {
        $this->ensureSameCompany($deck);

        return [
            'deck' => $this->serializeDeckSummary($deck->loadCount(['cards', 'versions']), $actor),
            'defaults' => $this->formDefaults($deck),
            'options' => $this->options(),
            'can' => [
                ...$this->pagePermissions($actor),
                'updateThisDeck' => $actor->can('update', $deck),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function showPage(User $actor, FlashcardDeck $deck): array
    {
        $this->ensureSameCompany($deck);
        $deck->load([
            'cards' => fn ($query) => $query->orderBy('display_order')->orderBy('created_at'),
            'versions' => fn ($query) => $query->with('creator')->withCount('lessonBindings'),
        ])->loadCount(['cards', 'versions']);

        return [
            'deck' => $this->serializeDeckDetail($deck, $actor),
            'cardDefaults' => $this->cardDefaults($deck),
            'can' => [
                ...$this->pagePermissions($actor),
                'updateThisDeck' => $actor->can('update', $deck),
                'publishThisDeck' => $actor->can('publish', $deck),
                'archiveThisDeck' => $actor->can('archive', $deck),
            ],
        ];
    }

    /**
     * @param  array{q: string, status: string, visibility: string, structure: string, perPage: int}  $filters
     * @return Builder<FlashcardDeck>
     */
    private function filteredQuery(array $filters): Builder
    {
        return FlashcardDeck::query()
            ->forCurrentCompany()
            ->when($filters['q'] !== '', fn (Builder $query) => $query->where(function (Builder $query) use ($filters): void {
                $query
                    ->where('title', 'like', "%{$filters['q']}%")
                    ->orWhere('description', 'like', "%{$filters['q']}%")
                    ->orWhere('language', 'like', "%{$filters['q']}%");
            }))
            ->when($filters['status'] !== 'all', fn (Builder $query) => $query->where('status', $filters['status']))
            ->when($filters['visibility'] !== 'all', fn (Builder $query) => $query->where('visibility', $filters['visibility']))
            ->when($filters['structure'] === 'has_cards', fn (Builder $query) => $query->has('cards'))
            ->when($filters['structure'] === 'missing_cards', fn (Builder $query) => $query->doesntHave('cards'))
            ->when($filters['structure'] === 'has_versions', fn (Builder $query) => $query->has('versions'))
            ->when($filters['structure'] === 'missing_versions', fn (Builder $query) => $query->doesntHave('versions'));
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        return [
            'statuses' => collect(ContentStatus::cases())->map(fn (ContentStatus $status): array => [
                'value' => $status->value,
                'label' => str($status->value)->replace('_', ' ')->title()->toString(),
            ])->values()->all(),
            'visibility' => collect(['private', 'company', 'organization', 'public'])->map(fn (string $visibility): array => [
                'value' => $visibility,
                'label' => str($visibility)->replace('_', ' ')->title()->toString(),
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function defaults(): array
    {
        return [
            'title' => '',
            'slug' => '',
            'description' => '',
            'language' => 'ja',
            'visibility' => 'private',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formDefaults(FlashcardDeck $deck): array
    {
        return [
            ...$this->defaults(),
            'title' => $deck->title,
            'slug' => $deck->slug,
            'description' => $deck->description ?? '',
            'language' => $deck->language ?? '',
            'visibility' => $deck->visibility,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function cardDefaults(FlashcardDeck $deck): array
    {
        return [
            'front_md' => '',
            'back_md' => '',
            'hint_md' => '',
            'media_json' => '[]',
            'display_order' => (string) ((int) $deck->cards->max('display_order') + 1),
        ];
    }

    /**
     * @return array<string, bool>
     */
    private function pagePermissions(User $actor): array
    {
        return [
            'viewFlashcards' => $actor->can('viewAny', FlashcardDeck::class),
            'createFlashcardDeck' => $actor->can('create', FlashcardDeck::class),
        ];
    }

    /**
     * @param  LengthAwarePaginator<int, FlashcardDeck>  $paginator
     * @return array<string, mixed>
     */
    private function serializePaginator(LengthAwarePaginator $paginator, User $actor): array
    {
        return [
            'data' => $paginator->getCollection()->map(fn (FlashcardDeck $deck): array => $this->serializeDeckSummary($deck, $actor))->values()->all(),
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
    private function serializeDeckSummary(FlashcardDeck $deck, User $actor): array
    {
        return [
            'id' => $deck->id,
            'title' => $deck->title,
            'slug' => $deck->slug,
            'description' => $deck->description,
            'language' => $deck->language,
            'status' => $this->enumValue($deck->status),
            'visibility' => $deck->visibility,
            'cardsCount' => (int) ($deck->getAttribute('cards_count') ?? 0),
            'versionsCount' => (int) ($deck->getAttribute('versions_count') ?? 0),
            'publishedAt' => $this->dates->iso($deck->published_at),
            'updatedAt' => $this->dates->iso($deck->updated_at),
            'can' => [
                'view' => $actor->can('view', $deck),
                'update' => $actor->can('update', $deck),
                'publish' => $actor->can('publish', $deck),
                'archive' => $actor->can('archive', $deck),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeDeckDetail(FlashcardDeck $deck, User $actor): array
    {
        return [
            ...$this->serializeDeckSummary($deck, $actor),
            'builderState' => [
                'isLocked' => $this->enumValue($deck->status) === ContentStatus::Archived->value,
                'canEdit' => $actor->can('update', $deck),
                'missingCards' => $deck->cards->isEmpty(),
            ],
            'publishState' => $this->serializePublishState($deck, $actor),
            'cards' => $deck->cards
                ->map(fn (FlashcardCard $card): array => [
                    'id' => $card->id,
                    'frontMd' => $card->front_md,
                    'backMd' => $card->back_md,
                    'hintMd' => $card->hint_md,
                    'mediaJson' => $card->media_json ?? [],
                    'displayOrder' => $card->display_order,
                    'updatedAt' => $this->dates->iso($card->updated_at),
                ])->values()->all(),
            'versions' => $deck->versions
                ->sortByDesc('version_no')
                ->map(fn (FlashcardDeckVersion $version): array => [
                    'id' => $version->id,
                    'versionNo' => $version->version_no,
                    'cardsCount' => count((array) data_get($version->snapshot_json, 'cards', [])),
                    'createdAt' => $this->dates->iso($version->created_at),
                    'createdBy' => $version->creator?->name,
                    'isLatest' => $version->version_no === $deck->versions->max('version_no'),
                    'lessonBindingsCount' => (int) ($version->getAttribute('lesson_bindings_count') ?? 0),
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
    private function serializePublishState(FlashcardDeck $deck, User $actor): array
    {
        $versions = $deck->versions;
        $latestVersionNo = $versions->max('version_no');
        $latestVersion = $versions->sortByDesc('version_no')->first();
        $canPublish = $actor->can('publish', $deck);
        $blockers = $deck->cards->isEmpty() ? ['missing_cards'] : [];
        $hasUnpublishedChanges = $this->publisher->hasUnpublishedChanges($deck);

        return [
            'isDraft' => $this->enumValue($deck->status) === ContentStatus::Draft->value,
            'isPublished' => $this->enumValue($deck->status) === ContentStatus::Published->value,
            'canPublish' => $canPublish,
            'canPublishNow' => $canPublish && $blockers === [] && $hasUnpublishedChanges,
            'blockers' => $blockers,
            'hasUnpublishedChanges' => $hasUnpublishedChanges,
            'hasVersions' => $versions->isNotEmpty(),
            'latestVersionNo' => $latestVersionNo,
            'latestPublishedAt' => $latestVersion instanceof FlashcardDeckVersion ? $this->dates->iso($latestVersion->created_at) : null,
            'nextVersionNo' => (int) $latestVersionNo + 1,
        ];
    }

    private function ensureSameCompany(FlashcardDeck $deck): void
    {
        abort_unless($deck->company_id === $this->companyContext->id(), 404);
    }

    private function enumValue(mixed $value): mixed
    {
        return $value instanceof BackedEnum ? $value->value : $value;
    }
}
