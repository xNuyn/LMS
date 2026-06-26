<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomMember;

/**
 * @extends Factory<ClassroomMember>
 */
class ClassroomMemberFactory extends Factory
{
    protected $model = ClassroomMember::class;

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
            'user_id' => fn (array $attributes) => User::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'student_code' => null,
            'position_code' => ClassroomPosition::Student,
            'status' => ClassroomMemberStatus::Active,
            'source' => 'manual',
            'invited_by' => null,
            'joined_at' => now(),
            'left_at' => null,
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
