<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Models\User;
use Modules\LMS\Http\Requests\Flashcards\ArchiveFlashcardDeckRequest;
use Modules\LMS\Http\Requests\Flashcards\CreateFlashcardDeckRequest;
use Modules\LMS\Http\Requests\Flashcards\EditFlashcardDeckRequest;
use Modules\LMS\Http\Requests\Flashcards\IndexFlashcardDeckRequest;
use Modules\LMS\Http\Requests\Flashcards\ShowFlashcardDeckRequest;
use Modules\LMS\Http\Requests\Flashcards\StoreFlashcardDeckRequest;
use Modules\LMS\Http\Requests\Flashcards\UpdateFlashcardDeckRequest;
use Modules\LMS\Models\FlashcardDeck;
use Modules\LMS\Services\Content\FlashcardDeckMutationService;
use Modules\LMS\Services\Content\FlashcardDeckPageService;

class FlashcardDeckController extends Controller
{
    public function index(IndexFlashcardDeckRequest $request, FlashcardDeckPageService $decks): Response
    {
        return Inertia::render('lms/flashcards/index', $decks->indexPage(
            actor: $this->user($request->user()),
            filters: $request->filters(),
        ));
    }

    public function create(CreateFlashcardDeckRequest $request, FlashcardDeckPageService $decks): Response
    {
        return Inertia::render('lms/flashcards/create', $decks->createPage(
            actor: $this->user($request->user()),
        ));
    }

    public function store(StoreFlashcardDeckRequest $request, FlashcardDeckMutationService $decks): RedirectResponse
    {
        $deck = $decks->create($this->user($request->user()), $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Flashcard deck {$deck->title} was created.",
        ]);

        return to_route('lms.flashcards.show', $deck);
    }

    public function show(ShowFlashcardDeckRequest $request, FlashcardDeck $deck, FlashcardDeckPageService $decks): Response
    {
        return Inertia::render('lms/flashcards/show', $decks->showPage(
            actor: $this->user($request->user()),
            deck: $deck,
        ));
    }

    public function edit(EditFlashcardDeckRequest $request, FlashcardDeck $deck, FlashcardDeckPageService $decks): Response
    {
        return Inertia::render('lms/flashcards/edit', $decks->editPage(
            actor: $this->user($request->user()),
            deck: $deck,
        ));
    }

    public function update(UpdateFlashcardDeckRequest $request, FlashcardDeck $deck, FlashcardDeckMutationService $decks): RedirectResponse
    {
        $deck = $decks->update($deck, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Flashcard deck {$deck->title} was updated.",
        ]);

        return to_route('lms.flashcards.show', $deck);
    }

    public function archive(ArchiveFlashcardDeckRequest $request, FlashcardDeck $deck, FlashcardDeckMutationService $decks): RedirectResponse
    {
        $deck = $decks->archive($deck);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Flashcard deck {$deck->title} was archived.",
        ]);

        return to_route('lms.flashcards.show', $deck);
    }

    private function user(mixed $user): User
    {
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
