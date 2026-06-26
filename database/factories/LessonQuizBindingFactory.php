<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\LMS\Enums\LessonType;
use Modules\LMS\Models\Lesson;
use Modules\LMS\Models\LessonQuizBinding;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\QuizVersion;

/** @extends Factory<LessonQuizBinding> */
class LessonQuizBindingFactory extends Factory
{
    protected $model = LessonQuizBinding::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'lesson_id' => fn (array $attributes) => Lesson::factory()->state([
                'company_id' => $attributes['company_id'],
                'lesson_type' => LessonType::Quiz,
            ]),
            'quiz_id' => fn (array $attributes) => Quiz::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'quiz_version_id' => fn (array $attributes) => QuizVersion::factory()->state([
                'company_id' => $attributes['company_id'],
                'quiz_id' => $attributes['quiz_id'],
            ]),
            'quiz_snapshot_json' => ['title' => 'Japanese checkpoint'],
        ];
    }
}
