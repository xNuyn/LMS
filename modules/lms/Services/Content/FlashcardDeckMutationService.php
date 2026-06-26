<?php

namespace Modules\LMS\Services\Content;

use Illuminate\Support\Facades\DB;
use Modules\Core\Models\User;
use Modules\Core\Support\CompanyContext;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Models\FlashcardCard;
use Modules\LMS\Models\FlashcardDeck;

class FlashcardDeckMutationService
{
    public function __construct(private readonly CompanyContext $companyContext) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(User $actor, array $attributes): FlashcardDeck
    {
        return DB::transaction(function () use ($actor, $attributes): FlashcardDeck {
            return FlashcardDeck::query()->create([
                ...$this->deckAttributes($attributes),
                'company_id' => $this->companyContext->id(),
                'status' => ContentStatus::Draft,
                'created_by' => $actor->id,
            ]);
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(FlashcardDeck $deck, array $attributes): FlashcardDeck
    {
        $this->ensureSameCompany($deck);

        DB::transaction(function () use ($attributes, $deck): void {
            $deck->update($this->deckAttributes($attributes));
        }, 3);

        return $deck->refresh();
    }

    public function archive(FlashcardDeck $deck): FlashcardDeck
    {
        $this->ensureSameCompany($deck);

        $deck->update(['status' => ContentStatus::Archived]);

        return $deck->refresh();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createCard(FlashcardDeck $deck, array $attributes): FlashcardCard
    {
        $this->ensureSameCompany($deck);

        return DB::transaction(function () use ($attributes, $deck): FlashcardCard {
            return FlashcardCard::query()->create([
                ...$this->cardAttributes($attributes),
                'company_id' => $deck->company_id,
                'deck_id' => $deck->id,
                'display_order' => $attributes['display_order'] ?? $this->nextCardOrder($deck),
            ]);
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateCard(FlashcardDeck $deck, FlashcardCard $card, array $attributes): FlashcardCard
    {
        $this->ensureCardBelongsToDeck($deck, $card);

        DB::transaction(function () use ($attributes, $card): void {
            $card->update($this->cardAttributes($attributes));
        }, 3);

        return $card->refresh();
    }

    public function deleteCard(FlashcardDeck $deck, FlashcardCard $card): void
    {
        $this->ensureCardBelongsToDeck($deck, $card);

        $card->delete();
    }

    /**
     * @param  array<int, array{id: string, display_order: int}>  $cards
     */
    public function reorderCards(FlashcardDeck $deck, array $cards): void
    {
        $this->ensureSameCompany($deck);

        DB::transaction(function () use ($cards, $deck): void {
            foreach ($cards as $card) {
                FlashcardCard::query()
                    ->where('company_id', $deck->company_id)
                    ->where('deck_id', $deck->id)
                    ->where('id', $card['id'])
                    ->update(['display_order' => $card['display_order']]);
            }
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function deckAttributes(array $attributes): array
    {
        return [
            'title' => $attributes['title'],
            'slug' => $attributes['slug'],
            'description' => $attributes['description'] ?? null,
            'language' => $attributes['language'] ?? null,
            'visibility' => $attributes['visibility'],
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function cardAttributes(array $attributes): array
    {
        return [
            'front_md' => $attributes['front_md'],
            'back_md' => $attributes['back_md'],
            'hint_md' => $attributes['hint_md'] ?? null,
            'media_json' => $attributes['media_json'] ?? [],
            'display_order' => $attributes['display_order'] ?? 0,
        ];
    }

    private function nextCardOrder(FlashcardDeck $deck): int
    {
        return (int) FlashcardCard::query()
            ->where('deck_id', $deck->id)
            ->max('display_order') + 1;
    }

    private function ensureSameCompany(FlashcardDeck $deck): void
    {
        abort_unless($deck->company_id === $this->companyContext->id(), 404);
    }

    private function ensureCardBelongsToDeck(FlashcardDeck $deck, FlashcardCard $card): void
    {
        $this->ensureSameCompany($deck);

        abort_unless($card->company_id === $deck->company_id && $card->deck_id === $deck->id, 404);
    }
}
