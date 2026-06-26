<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\LMS\Enums\LessonType;
use Modules\LMS\Models\FlashcardDeck;
use Modules\LMS\Models\FlashcardDeckVersion;
use Modules\LMS\Models\Lesson;
use Modules\LMS\Models\LessonFlashcardBinding;

/**
 * @extends Factory<LessonFlashcardBinding>
 */
class LessonFlashcardBindingFactory extends Factory
{
    protected $model = LessonFlashcardBinding::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'lesson_id' => fn (array $attributes) => Lesson::factory()->state([
                'company_id' => $attributes['company_id'],
                'lesson_type' => LessonType::Flashcard,
            ]),
            'flashcard_deck_id' => fn (array $attributes) => FlashcardDeck::factory()->published()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'flashcard_deck_version_id' => fn (array $attributes) => FlashcardDeckVersion::factory()->state([
                'company_id' => $attributes['company_id'],
                'deck_id' => $attributes['flashcard_deck_id'],
            ]),
            'flashcard_snapshot_json' => [
                'deck' => ['title' => 'Kana deck'],
                'cards' => [
                    ['id' => null, 'front' => 'こんにちは', 'back' => 'Hello', 'hint' => null, 'media' => [], 'display_order' => 0],
                    ['id' => null, 'front' => 'ありがとう', 'back' => 'Thank you', 'hint' => null, 'media' => [], 'display_order' => 1],
                ],
            ],
        ];
    }

    public function forLesson(Lesson $lesson): static
    {
        return $this->state(fn (array $attributes) => [
            'company_id' => $lesson->company_id,
            'lesson_id' => $lesson->id,
        ]);
    }
}
