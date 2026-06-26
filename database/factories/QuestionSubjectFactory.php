<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Core\Models\Company;
use Modules\LMS\Models\QuestionSubject;

/** @extends Factory<QuestionSubject> */
class QuestionSubjectFactory extends Factory
{
    protected $model = QuestionSubject::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Japanese '.fake()->unique()->word();

        return [
            'company_id' => Company::factory(),
            'name' => $name,
            'code' => Str::upper(Str::slug($name, '_')),
            'description' => fake()->sentence(),
            'display_order' => fake()->numberBetween(1, 20),
        ];
    }

    public function forCompany(Company $company): static
    {
        return $this->state(fn (array $attributes) => [
            'company_id' => $company->id,
        ]);
    }
}
