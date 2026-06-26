<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Enums\ProgressStatus;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\Progress;

/**
 * @extends Factory<Progress>
 */
class ProgressFactory extends Factory
{
    protected $model = Progress::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'user_id' => fn (array $attributes) => User::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'course_id' => fn (array $attributes) => Course::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'classroom_id' => fn (array $attributes) => Classroom::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'progress_percent' => 0,
            'completed_lessons' => 0,
            'total_lessons' => 0,
            'last_activity_at' => null,
            'status' => ProgressStatus::NotStarted,
        ];
    }
}
