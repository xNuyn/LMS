<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\LMS\Enums\LessonType;
use Modules\LMS\Models\Lesson;
use Modules\LMS\Models\LessonEmbed;

/**
 * @extends Factory<LessonEmbed>
 */
class LessonEmbedFactory extends Factory
{
    protected $model = LessonEmbed::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'lesson_id' => fn (array $attributes) => Lesson::factory()->state([
                'company_id' => $attributes['company_id'],
                'lesson_type' => LessonType::Embed,
            ]),
            'embed_type' => 'video',
            'embed_url' => 'https://example.com/japanese/'.fake()->slug(),
            'title' => fake()->sentence(4),
            'metadata_json' => [
                'provider' => 'external',
                'duration_seconds' => fake()->numberBetween(60, 900),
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
