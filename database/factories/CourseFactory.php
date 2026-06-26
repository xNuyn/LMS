<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Models\Course;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    protected $model = Course::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = sprintf(
            'Japanese %s %s %s',
            fake()->unique()->word(),
            fake()->unique()->word(),
            fake()->unique()->word(),
        );

        return [
            'company_id' => Company::factory(),
            'title' => $title,
            'slug' => Str::slug($title),
            'subtitle' => fake()->sentence(6),
            'description' => fake()->paragraph(),
            'language' => 'ja',
            'difficulty' => fake()->randomElement(['n5', 'n4', 'n3']),
            'estimated_duration_minutes' => fake()->numberBetween(60, 480),
            'status' => ContentStatus::Draft,
            'created_by' => User::factory(),
            'updated_by' => null,
            'published_at' => null,
            'archived_at' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ContentStatus::Published,
            'published_at' => now(),
        ]);
    }

    public function forCompany(Company $company): static
    {
        return $this->state(fn (array $attributes) => [
            'company_id' => $company->id,
            'created_by' => User::factory()->for($company),
        ]);
    }
}
