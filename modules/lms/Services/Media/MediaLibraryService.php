<?php

namespace Modules\LMS\Services\Media;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\Core\Support\CompanyContext;
use Modules\Core\Support\Date\DateFormatter;
use Modules\LMS\Models\MediaAsset;
use Modules\LMS\Models\MediaAttachment;

class MediaLibraryService
{
    public function __construct(
        private readonly CompanyContext $companyContext,
        private readonly DateFormatter $dates,
    ) {}

    /**
     * @param  array{q: string, assetType: string}  $filters
     * @return array<string, mixed>
     */
    public function indexPage(User $actor, array $filters): array
    {
        $paginator = $this->filteredQuery($filters)
            ->withCount('attachments')
            ->latest('updated_at')
            ->paginate(12)
            ->withQueryString();

        return [
            'assets' => $this->serializePaginator($paginator, $actor),
            'filters' => $filters,
            'options' => [
                'assetTypes' => ['image', 'video', 'audio', 'document', 'other'],
            ],
            'can' => [
                'manageMedia' => $actor->can('create', MediaAsset::class),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function upload(User $actor, UploadedFile $file, array $attributes): MediaAsset
    {
        return DB::transaction(function () use ($actor, $attributes, $file): MediaAsset {
            $path = $file->store('lms/media', 'local');

            return MediaAsset::query()->create([
                'company_id' => $this->currentCompany()->id,
                'disk' => 'local',
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                'size_bytes' => $file->getSize(),
                'checksum' => hash_file('sha256', $file->getRealPath()),
                'asset_type' => $attributes['asset_type'],
                'title' => $attributes['title'] ?? null,
                'metadata_json' => $attributes['metadata_json'] ?? [],
                'uploaded_by' => $actor->id,
            ]);
        }, 3);
    }

    /**
     * @return array<string, mixed>
     */
    public function showPage(User $actor, MediaAsset $asset): array
    {
        $this->ensureSameCompany($asset);
        $asset->load(['uploader:id,name,email', 'attachments.attachable']);

        return [
            'asset' => [
                ...$this->serializeAsset($asset, $actor),
                'disk' => $asset->disk,
                'path' => $asset->path,
                'previewAvailable' => Storage::disk($asset->disk)->exists($asset->path),
                'previewUrl' => route('lms.media.preview', $asset),
                'checksum' => $asset->checksum,
                'metadata' => $asset->metadata_json ?? [],
                'uploadedBy' => $asset->uploader?->name,
                'createdAt' => $this->dates->iso($asset->created_at),
            ],
            'attachments' => $asset->attachments
                ->map(fn (MediaAttachment $attachment): array => [
                    'id' => $attachment->id,
                    'attachableType' => class_basename($attachment->attachable_type),
                    'attachableId' => $attachment->attachable_id,
                    'attachableLabel' => $this->attachableLabel($attachment->attachable, $attachment->attachable_id),
                    'purpose' => $attachment->purpose,
                    'displayOrder' => $attachment->display_order,
                ])
                ->values()
                ->all(),
            'options' => [
                'assetTypes' => ['image', 'video', 'audio', 'document', 'other'],
            ],
            'can' => [
                'updateAsset' => $actor->can('update', $asset),
                'downloadAsset' => $actor->can('view', $asset),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(MediaAsset $asset, array $attributes): MediaAsset
    {
        $this->ensureSameCompany($asset);

        $asset->update($attributes);

        return $asset->refresh();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function attach(MediaAsset $asset, array $attributes): MediaAttachment
    {
        $this->ensureSameCompany($asset);
        unset($attributes['confirm_attachable_exists']);

        return DB::transaction(function () use ($asset, $attributes): MediaAttachment {
            return MediaAttachment::query()->create([
                ...$attributes,
                'company_id' => $asset->company_id,
                'media_asset_id' => $asset->id,
            ]);
        }, 3);
    }

    public function assertReadable(MediaAsset $asset): MediaAsset
    {
        abort_unless(Storage::disk($asset->disk)->exists($asset->path), 404);

        return $asset;
    }

    /**
     * @param  array{q: string, assetType: string}  $filters
     * @return Builder<MediaAsset>
     */
    private function filteredQuery(array $filters): Builder
    {
        return MediaAsset::query()
            ->forCurrentCompany()
            ->when($filters['q'] !== '', fn (Builder $query) => $query->where(
                fn (Builder $query) => $query
                    ->where('title', 'like', "%{$filters['q']}%")
                    ->orWhere('original_name', 'like', "%{$filters['q']}%"),
            ))
            ->when($filters['assetType'] !== 'all', fn (Builder $query) => $query->where('asset_type', $filters['assetType']));
    }

    /**
     * @param  LengthAwarePaginator<int, MediaAsset>  $paginator
     * @return array<string, mixed>
     */
    private function serializePaginator(LengthAwarePaginator $paginator, User $actor): array
    {
        return [
            'data' => $paginator->getCollection()->map(fn (MediaAsset $asset): array => $this->serializeAsset($asset, $actor))->values()->all(),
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
    private function serializeAsset(MediaAsset $asset, User $actor): array
    {
        return [
            'id' => $asset->id,
            'title' => $asset->title,
            'originalName' => $asset->original_name,
            'mimeType' => $asset->mime_type,
            'assetType' => $asset->asset_type,
            'sizeBytes' => $asset->size_bytes,
            'attachmentsCount' => $asset->getAttributes()['attachments_count'] ?? $asset->attachments()->count(),
            'updatedAt' => $this->dates->iso($asset->updated_at),
            'can' => [
                'view' => $actor->can('view', $asset),
                'update' => $actor->can('update', $asset),
                'delete' => $actor->can('delete', $asset),
            ],
        ];
    }

    private function currentCompany(): Company
    {
        $company = $this->companyContext->company();

        abort_unless($company instanceof Company, 403);

        return $company;
    }

    private function ensureSameCompany(MediaAsset $asset): void
    {
        abort_unless($asset->company_id === $this->companyContext->id(), 404);
    }

    private function attachableLabel(?Model $attachable, string $fallback): string
    {
        if (! $attachable instanceof Model) {
            return $fallback;
        }

        $attributes = $attachable->getAttributes();

        foreach (['title', 'name'] as $attribute) {
            $value = $attributes[$attribute] ?? null;

            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return $fallback;
    }
}
