<?php

namespace Modules\Core\Services\Sample;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Modules\Core\Enums\SampleItemPriority;
use Modules\Core\Enums\SampleItemStatus;
use Modules\Core\Models\SampleItem;
use Modules\Core\Support\CompanyContext;
use Modules\Core\Support\Date\DateFormatter;

class SampleItemPageService
{
    public function __construct(
        private readonly CompanyContext $companyContext,
        private readonly DateFormatter $dates,
    ) {}

    /**
     * @return array{q: string, status: string, priority: string, category: string, visibility: string, view: string, sort: string}
     */
    public function filters(Request $request): array
    {
        $status = $request->string('status')->toString();
        $priority = $request->string('priority')->toString();
        $category = $request->string('category')->toString();
        $visibility = $request->string('visibility')->toString();
        $view = $request->string('view')->toString();
        $sort = $request->string('sort')->toString();

        return [
            'q' => $request->string('q')->trim()->toString(),
            'status' => in_array($status, SampleItemStatus::values(), true) ? $status : 'all',
            'priority' => in_array($priority, SampleItemPriority::values(), true) ? $priority : 'all',
            'category' => in_array($category, $this->categoryValues(), true) ? $category : 'all',
            'visibility' => in_array($visibility, ['all', 'public', 'private'], true) ? $visibility : 'all',
            'view' => in_array($view, ['cards', 'list'], true) ? $view : 'list',
            'sort' => in_array($sort, ['updated', 'due_date', 'title'], true) ? $sort : 'updated',
        ];
    }

    /**
     * @param  array{q: string, status: string, priority: string, category: string, visibility: string, view: string, sort: string}  $filters
     * @return array<string, mixed>
     */
    public function listProps(array $filters, int $perPage): array
    {
        $paginator = $this->filteredQuery($filters)
            ->with('creator:id,name')
            ->paginate($perPage)
            ->withQueryString();

        return [
            'items' => [
                'data' => $paginator->getCollection()
                    ->map(fn (SampleItem $sampleItem): array => $this->serializeItem($sampleItem))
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
                    'first' => $paginator->url(1),
                    'previous' => $paginator->previousPageUrl(),
                    'next' => $paginator->nextPageUrl(),
                    'last' => $paginator->url($paginator->lastPage()),
                ],
            ],
            'filters' => $filters,
            'options' => $this->options(),
            'stats' => $this->stats(),
        ];
    }

    /**
     * @param  array{q: string, status: string, priority: string, category: string, visibility: string, view: string, sort: string}  $filters
     * @return array<string, mixed>
     */
    public function workbenchProps(Request $request, array $filters, int $perPage): array
    {
        $props = $this->listProps($filters, $perPage);

        return [
            ...$props,
            'selectedItem' => $this->selectedItem($request, $props['items']['data']),
            'defaults' => $this->defaults(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function createProps(): array
    {
        return [
            'defaults' => $this->defaults(),
            'options' => $this->options(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function latestDetailProps(): array
    {
        return [
            'item' => $this->latestItem(),
            'options' => $this->options(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function itemDetailProps(SampleItem $sampleItem): array
    {
        $this->ensureSameCompany($sampleItem);
        $sampleItem->load('creator:id,name');

        return [
            'item' => $this->serializeItem($sampleItem),
            'options' => $this->options(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function dialogsProps(): array
    {
        return [
            'item' => $this->latestItem(),
            'defaults' => $this->defaults(),
            'options' => $this->options(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function latestItem(): ?array
    {
        $sampleItem = SampleItem::query()
            ->forCurrentCompany()
            ->with('creator:id,name')
            ->latest('updated_at')
            ->first();

        return $sampleItem instanceof SampleItem ? $this->serializeItem($sampleItem) : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function defaults(): array
    {
        return [
            'sample_code' => '',
            'title' => '',
            'summary' => '',
            'status' => SampleItemStatus::Draft->value,
            'priority' => SampleItemPriority::Medium->value,
            'category' => 'operations',
            'owner_name' => '',
            'due_date' => '',
            'estimate_hours' => '0',
            'is_public' => false,
            'tag_list' => '',
            'return_to' => 'detail',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        return [
            'statuses' => collect(SampleItemStatus::cases())
                ->map(fn (SampleItemStatus $status): array => [
                    'value' => $status->value,
                    'label' => __("core::sample.statuses.{$status->value}"),
                ])
                ->values(),
            'priorities' => collect(SampleItemPriority::cases())
                ->map(fn (SampleItemPriority $priority): array => [
                    'value' => $priority->value,
                    'label' => __("core::sample.priorities.{$priority->value}"),
                ])
                ->values(),
            'categories' => collect($this->categoryValues())
                ->map(fn (string $category): array => [
                    'value' => $category,
                    'label' => __("core::sample.categories.{$category}"),
                ])
                ->values(),
        ];
    }

    /**
     * @return array{total: int, active: int, blocked: int, archived: int, dueSoon: int, public: int}
     */
    private function stats(): array
    {
        $query = SampleItem::query()->forCurrentCompany();

        return [
            'total' => (clone $query)->count(),
            'active' => (clone $query)->where('status', SampleItemStatus::Active->value)->count(),
            'blocked' => (clone $query)->where('status', SampleItemStatus::Blocked->value)->count(),
            'archived' => (clone $query)->where('status', SampleItemStatus::Archived->value)->count(),
            'dueSoon' => (clone $query)
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<=', now()->addDays(7))
                ->where('status', '!=', SampleItemStatus::Archived->value)
                ->count(),
            'public' => (clone $query)->where('is_public', true)->count(),
        ];
    }

    /**
     * @param  array{q: string, status: string, priority: string, category: string, visibility: string, view: string, sort: string}  $filters
     * @return Builder<SampleItem>
     */
    private function filteredQuery(array $filters): Builder
    {
        $query = SampleItem::query()
            ->forCurrentCompany()
            ->when($filters['q'] !== '', function (Builder $query) use ($filters): void {
                $query->where(function (Builder $query) use ($filters): void {
                    $query
                        ->where('sample_code', 'like', "%{$filters['q']}%")
                        ->orWhere('title', 'like', "%{$filters['q']}%")
                        ->orWhere('owner_name', 'like', "%{$filters['q']}%")
                        ->orWhere('summary', 'like', "%{$filters['q']}%");
                });
            })
            ->when($filters['status'] !== 'all', fn (Builder $query) => $query->where('status', $filters['status']))
            ->when($filters['priority'] !== 'all', fn (Builder $query) => $query->where('priority', $filters['priority']))
            ->when($filters['category'] !== 'all', fn (Builder $query) => $query->where('category', $filters['category']))
            ->when($filters['visibility'] === 'public', fn (Builder $query) => $query->where('is_public', true))
            ->when($filters['visibility'] === 'private', fn (Builder $query) => $query->where('is_public', false));

        return $this->applySort($query, $filters['sort']);
    }

    /**
     * @param  Builder<SampleItem>  $query
     * @return Builder<SampleItem>
     */
    private function applySort(Builder $query, string $sort): Builder
    {
        return match ($sort) {
            'due_date' => $query
                ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
                ->orderBy('due_date')
                ->latest('updated_at'),
            'title' => $query->orderBy('title')->latest('updated_at'),
            default => $query->latest('updated_at'),
        };
    }

    /**
     * @param  array<int, array<string, mixed>>  $serializedItems
     * @return array<string, mixed>|null
     */
    private function selectedItem(Request $request, array $serializedItems): ?array
    {
        $selectedCode = $request->string('selected')->toString();

        if ($selectedCode !== '') {
            $sampleItem = SampleItem::query()
                ->forCurrentCompany()
                ->with('creator:id,name')
                ->where('sample_code', $selectedCode)
                ->first();

            if ($sampleItem instanceof SampleItem) {
                return $this->serializeItem($sampleItem);
            }
        }

        $firstItem = collect($serializedItems)->first();

        return is_array($firstItem) ? $firstItem : null;
    }

    /**
     * @return list<string>
     */
    private function categoryValues(): array
    {
        return ['operations', 'knowledge', 'delivery', 'compliance'];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeItem(SampleItem $sampleItem): array
    {
        $statusAttribute = $sampleItem->getAttribute('status');
        $priorityAttribute = $sampleItem->getAttribute('priority');
        $tagsAttribute = $sampleItem->getAttribute('tags');
        $status = $statusAttribute instanceof SampleItemStatus ? $statusAttribute->value : (string) $statusAttribute;
        $priority = $priorityAttribute instanceof SampleItemPriority ? $priorityAttribute->value : (string) $priorityAttribute;
        $tags = is_array($tagsAttribute) ? array_values($tagsAttribute) : [];

        return [
            'id' => $sampleItem->id,
            'sampleCode' => $sampleItem->sample_code,
            'title' => $sampleItem->title,
            'summary' => $sampleItem->summary,
            'status' => $status,
            'priority' => $priority,
            'category' => $sampleItem->category,
            'ownerName' => $sampleItem->owner_name,
            'dueDate' => $this->dates->date($sampleItem->due_date),
            'estimateHours' => $sampleItem->estimate_hours,
            'isPublic' => $sampleItem->is_public,
            'tags' => $tags,
            'creatorName' => $sampleItem->creator?->name,
            'createdAt' => $this->dates->iso($sampleItem->created_at),
            'updatedAt' => $this->dates->iso($sampleItem->updated_at),
        ];
    }

    private function ensureSameCompany(SampleItem $sampleItem): void
    {
        abort_unless($sampleItem->company_id === $this->companyContext->id(), 404);
    }
}
