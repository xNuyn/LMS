<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Models\FlashcardDeck;

/**
 * @extends Factory<FlashcardDeck>
 */
class FlashcardDeckFactory extends Factory
{
    protected $model = FlashcardDeck::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = 'Kana '.fake()->sentence(2);

        return [
            'company_id' => Company::factory(),
            'title' => $title,
            'slug' => str($title)->slug().'-'.fake()->unique()->numberBetween(1000, 9999),
            'description' => fake()->paragraph(),
            'language' => 'ja',
            'status' => ContentStatus::Draft,
            'visibility' => 'private',
            'created_by' => fn (array $attributes) => User::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'published_at' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (): array => [
            'status' => ContentStatus::Published,
            'published_at' => now(),
        ]);
    }
}
