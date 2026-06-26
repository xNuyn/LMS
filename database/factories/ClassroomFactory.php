<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Enums\ClassroomStatus;
use Modules\LMS\Models\Classroom;

/**
 * @extends Factory<Classroom>
 */
class ClassroomFactory extends Factory
{
    protected $model = Classroom::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'name' => 'Japanese '.fake()->unique()->bothify('Class ##'),
            'code' => strtoupper(fake()->unique()->bothify('JP-###')),
            'description' => fake()->sentence(),
            'status' => ClassroomStatus::Draft,
            'starts_at' => now()->addWeek(),
            'ends_at' => now()->addMonths(3),
            'created_by' => User::factory(),
            'updated_by' => null,
        ];
    }
}
