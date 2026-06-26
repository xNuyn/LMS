<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\LMS\Models\FlashcardCard;
use Modules\LMS\Models\FlashcardDeck;

/**
 * @extends Factory<FlashcardCard>
 */
class FlashcardCardFactory extends Factory
{
    protected $model = FlashcardCard::class;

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
            'front_md' => fake()->word(),
            'back_md' => fake()->sentence(3),
            'hint_md' => fake()->optional()->sentence(),
            'media_json' => [],
            'display_order' => fake()->numberBetween(0, 20),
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
