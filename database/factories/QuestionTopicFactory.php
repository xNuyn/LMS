<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Core\Models\Company;
use Modules\LMS\Models\QuestionSubject;
use Modules\LMS\Models\QuestionTopic;

/** @extends Factory<QuestionTopic> */
class QuestionTopicFactory extends Factory
{
    protected $model = QuestionTopic::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Japanese '.fake()->unique()->word();

        return [
            'company_id' => Company::factory(),
            'subject_id' => fn (array $attributes) => QuestionSubject::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'name' => $name,
            'code' => Str::upper(Str::slug($name, '_')),
            'description' => fake()->sentence(),
            'display_order' => fake()->numberBetween(1, 20),
        ];
    }

    public function forSubject(QuestionSubject $subject): static
    {
        return $this->state(fn (array $attributes) => [
            'company_id' => $subject->company_id,
            'subject_id' => $subject->id,
        ]);
    }
}
