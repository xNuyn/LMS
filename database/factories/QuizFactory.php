<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Enums\QuizType;
use Modules\LMS\Models\Quiz;

/**
 * @extends Factory<Quiz>
 */
class QuizFactory extends Factory
{
    protected $model = Quiz::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'title' => 'Japanese '.fake()->sentence(3),
            'description' => fake()->paragraph(),
            'quiz_type' => QuizType::Checkpoint,
            'status' => ContentStatus::Draft,
            'visibility' => 'private',
            'created_by' => User::factory(),
            'published_at' => null,
        ];
    }
}
