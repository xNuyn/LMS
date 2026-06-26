<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Modules\Core\Models\User;
use Modules\LMS\Http\Requests\Flashcards\PublishFlashcardDeckRequest;
use Modules\LMS\Models\FlashcardDeck;
use Modules\LMS\Services\Content\FlashcardDeckPublishService;

class FlashcardDeckPublishController extends Controller
{
    public function store(
        PublishFlashcardDeckRequest $request,
        FlashcardDeck $deck,
        FlashcardDeckPublishService $publisher,
    ): RedirectResponse {
        $version = $publisher->publish($deck, $this->user($request->user()));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Flashcard deck v{$version->version_no} was published.",
        ]);

        return to_route('lms.flashcards.show', $deck);
    }

    private function user(mixed $user): User
    {
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
