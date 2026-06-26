<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Modules\LMS\Http\Requests\Flashcards\DestroyFlashcardCardRequest;
use Modules\LMS\Http\Requests\Flashcards\ReorderFlashcardCardsRequest;
use Modules\LMS\Http\Requests\Flashcards\StoreFlashcardCardRequest;
use Modules\LMS\Http\Requests\Flashcards\UpdateFlashcardCardRequest;
use Modules\LMS\Models\FlashcardCard;
use Modules\LMS\Models\FlashcardDeck;
use Modules\LMS\Services\Content\FlashcardDeckMutationService;

class FlashcardDeckCardController extends Controller
{
    public function store(StoreFlashcardCardRequest $request, FlashcardDeck $deck, FlashcardDeckMutationService $decks): RedirectResponse
    {
        $decks->createCard($deck, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Flashcard was added.',
        ]);

        return to_route('lms.flashcards.show', $deck);
    }

    public function update(
        UpdateFlashcardCardRequest $request,
        FlashcardDeck $deck,
        FlashcardCard $card,
        FlashcardDeckMutationService $decks,
    ): RedirectResponse {
        $decks->updateCard($deck, $card, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Flashcard was updated.',
        ]);

        return to_route('lms.flashcards.show', $deck);
    }

    public function destroy(
        DestroyFlashcardCardRequest $request,
        FlashcardDeck $deck,
        FlashcardCard $card,
        FlashcardDeckMutationService $decks,
    ): RedirectResponse {
        $decks->deleteCard($deck, $card);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Flashcard was deleted.',
        ]);

        return to_route('lms.flashcards.show', $deck);
    }

    public function reorder(ReorderFlashcardCardsRequest $request, FlashcardDeck $deck, FlashcardDeckMutationService $decks): RedirectResponse
    {
        $decks->reorderCards($deck, $request->validated('cards'));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Flashcard order was updated.',
        ]);

        return to_route('lms.flashcards.show', $deck);
    }
}
