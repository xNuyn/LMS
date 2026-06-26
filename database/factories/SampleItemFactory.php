<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Core\Enums\SampleItemPriority;
use Modules\Core\Enums\SampleItemStatus;
use Modules\Core\Models\Company;
use Modules\Core\Models\SampleItem;
use Modules\Core\Models\User;

/**
 * @extends Factory<SampleItem>
 */
class SampleItemFactory extends Factory
{
    protected $model = SampleItem::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'created_by_id' => User::factory(),
            'sample_code' => strtoupper(fake()->unique()->bothify('SMP-####')),
            'title' => fake()->sentence(4),
            'summary' => fake()->paragraph(),
            'status' => SampleItemStatus::Draft,
            'priority' => SampleItemPriority::Medium,
            'category' => 'operations',
            'owner_name' => fake()->name(),
            'due_date' => now()->addDays(fake()->numberBetween(7, 45))->toDateString(),
            'estimate_hours' => fake()->randomFloat(2, 1, 80),
            'is_public' => fake()->boolean(),
            'tags' => [Str::slug(fake()->word()), Str::slug(fake()->word())],
        ];
    }

    /**
     * Assign the sample item and creator to the same company.
     */
    public function forCompany(Company $company): static
    {
        return $this->state(fn (array $attributes) => [
            'company_id' => $company->id,
            'created_by_id' => User::factory()->for($company),
        ]);
    }
}
