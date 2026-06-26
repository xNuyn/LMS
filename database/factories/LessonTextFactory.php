<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\LMS\Enums\LessonType;
use Modules\LMS\Models\Lesson;
use Modules\LMS\Models\LessonText;

/**
 * @extends Factory<LessonText>
 */
class LessonTextFactory extends Factory
{
    protected $model = LessonText::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'lesson_id' => fn (array $attributes) => Lesson::factory()->state([
                'company_id' => $attributes['company_id'],
                'lesson_type' => LessonType::Text,
            ]),
            'body_md' => '# '.fake()->sentence(3)."\n\n".fake()->paragraph(),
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
