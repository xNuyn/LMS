<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Models\FlashcardDeck;
use Modules\LMS\Models\FlashcardDeckVersion;

/**
 * @extends Factory<FlashcardDeckVersion>
 */
class FlashcardDeckVersionFactory extends Factory
{
    protected $model = FlashcardDeckVersion::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'deck_id' => fn (array $attributes) => FlashcardDeck::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'version_no' => 1,
            'snapshot_json' => [
                'deck' => ['title' => 'Kana deck'],
                'cards' => [
                    ['id' => null, 'front' => 'こんにちは', 'back' => 'Hello', 'hint' => null, 'media' => [], 'display_order' => 0],
                ],
            ],
            'created_by' => fn (array $attributes) => User::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'created_at' => now(),
        ];
    }

    public function forDeck(FlashcardDeck $deck): static
    {
        return $this->state(fn (): array => [
            'company_id' => $deck->company_id,
            'deck_id' => $deck->id,
        ]);
    }
}
