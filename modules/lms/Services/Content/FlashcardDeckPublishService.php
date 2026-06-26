<?php

namespace Modules\LMS\Services\Content;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Core\Models\User;
use Modules\Core\Support\CompanyContext;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Models\FlashcardCard;
use Modules\LMS\Models\FlashcardDeck;
use Modules\LMS\Models\FlashcardDeckVersion;

class FlashcardDeckPublishService
{
    public function __construct(private readonly CompanyContext $companyContext) {}

    public function publish(FlashcardDeck $deck, User $actor): FlashcardDeckVersion
    {
        $this->ensureSameCompany($deck);
        $deck->load(['cards' => fn ($query) => $query->orderBy('display_order')->orderBy('created_at')]);
        $this->validatePublishChecklist($deck);
        $snapshot = $this->snapshot($deck);

        if ($deck->getAttribute('status') === ContentStatus::Published && ! $this->hasUnpublishedChanges($deck, $snapshot)) {
            throw ValidationException::withMessages([
                'deck' => __('lms::flashcards/show.publish.errors.no_unpublished_changes'),
            ]);
        }

        return DB::transaction(function () use ($actor, $deck, $snapshot): FlashcardDeckVersion {
            $version = FlashcardDeckVersion::query()->create([
                'company_id' => $deck->company_id,
                'deck_id' => $deck->id,
                'version_no' => $this->nextVersionNumber($deck),
                'snapshot_json' => $snapshot,
                'created_by' => $actor->id,
                'created_at' => now(),
            ]);

            $deck->update([
                'status' => ContentStatus::Published,
                'published_at' => $version->created_at,
            ]);

            return $version;
        }, 3);
    }

    /**
     * @return array<string, mixed>
     */
    public function snapshot(FlashcardDeck $deck): array
    {
        $deck->loadMissing(['cards']);

        return [
            'deck' => [
                'id' => $deck->id,
                'title' => $deck->title,
                'slug' => $deck->slug,
                'description' => $deck->description,
                'language' => $deck->language,
                'visibility' => $deck->visibility,
            ],
            'cards' => $deck->cards
                ->sortBy('display_order')
                ->map(fn (FlashcardCard $card): array => [
                    'id' => $card->id,
                    'front' => $card->front_md,
                    'back' => $card->back_md,
                    'hint' => $card->hint_md,
                    'media' => $card->media_json ?? [],
                    'display_order' => $card->display_order,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * @param  array<string, mixed>|null  $snapshot
     */
    public function hasUnpublishedChanges(FlashcardDeck $deck, ?array $snapshot = null): bool
    {
        $latestVersion = FlashcardDeckVersion::query()
            ->where('company_id', $deck->company_id)
            ->where('deck_id', $deck->id)
            ->latest('version_no')
            ->first();

        if (! $latestVersion instanceof FlashcardDeckVersion) {
            return true;
        }

        return ! $this->snapshotsMatch($snapshot ?? $this->snapshot($deck), $latestVersion->snapshot_json);
    }

    /**
     * @param  array<string, mixed>  $left
     */
    public function snapshotsMatch(array $left, mixed $right): bool
    {
        if (! is_array($right)) {
            return false;
        }

        return $this->canonicalSnapshot($left) === $this->canonicalSnapshot($right);
    }

    private function validatePublishChecklist(FlashcardDeck $deck): void
    {
        if ($deck->cards->isEmpty()) {
            throw ValidationException::withMessages([
                'cards' => __('lms::flashcards/show.publish.errors.missing_cards'),
            ]);
        }
    }

    /**
     * @param  array<mixed>  $snapshot
     * @return array<mixed>
     */
    private function canonicalSnapshot(array $snapshot): array
    {
        if (array_is_list($snapshot)) {
            return array_map(
                fn (mixed $value): mixed => is_array($value) ? $this->canonicalSnapshot($value) : $value,
                $snapshot,
            );
        }

        ksort($snapshot);

        foreach ($snapshot as $key => $value) {
            if (is_array($value)) {
                $snapshot[$key] = $this->canonicalSnapshot($value);
            }
        }

        return $snapshot;
    }

    private function nextVersionNumber(FlashcardDeck $deck): int
    {
        return (int) FlashcardDeckVersion::query()
            ->where('deck_id', $deck->id)
            ->max('version_no') + 1;
    }

    private function ensureSameCompany(FlashcardDeck $deck): void
    {
        abort_unless($deck->company_id === $this->companyContext->id(), 404);
    }
}
