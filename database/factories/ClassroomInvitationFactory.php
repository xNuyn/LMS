<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Enums\ClassroomInvitationStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomInvitation;

/**
 * @extends Factory<ClassroomInvitation>
 */
class ClassroomInvitationFactory extends Factory
{
    protected $model = ClassroomInvitation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'classroom_id' => fn (array $attributes) => Classroom::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'email' => fake()->unique()->safeEmail(),
            'token_hash' => hash('sha256', fake()->unique()->uuid()),
            'position_code' => ClassroomPosition::Student,
            'status' => ClassroomInvitationStatus::Pending,
            'expires_at' => now()->addDays(7),
            'accepted_by' => null,
            'accepted_at' => null,
            'created_by' => fn (array $attributes) => User::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
        ];
    }

    public function forClassroom(Classroom $classroom): static
    {
        return $this->state(fn (array $attributes) => [
            'company_id' => $classroom->company_id,
            'classroom_id' => $classroom->id,
        ]);
    }
}
