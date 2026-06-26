<?php

namespace Modules\LMS\Services\Classroom;

use Illuminate\Support\Facades\DB;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\Core\Support\CompanyContext;
use Modules\LMS\Enums\ClassroomStatus;
use Modules\LMS\Models\Classroom;

class ClassroomMutationService
{
    public function __construct(private readonly CompanyContext $companyContext) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(User $actor, array $attributes): Classroom
    {
        return DB::transaction(function () use ($actor, $attributes): Classroom {
            return Classroom::query()->create([
                ...$attributes,
                'company_id' => $this->currentCompany()->id,
                'status' => ClassroomStatus::Draft,
                'created_by' => $actor->id,
            ]);
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Classroom $classroom, User $actor, array $attributes): Classroom
    {
        $this->ensureSameCompany($classroom);

        DB::transaction(function () use ($actor, $attributes, $classroom): void {
            $classroom->update([
                ...$attributes,
                'updated_by' => $actor->id,
            ]);
        }, 3);

        return $classroom->refresh();
    }

    public function activate(Classroom $classroom, User $actor): Classroom
    {
        return $this->transition($classroom, $actor, ClassroomStatus::Active);
    }

    public function close(Classroom $classroom, User $actor): Classroom
    {
        return $this->transition($classroom, $actor, ClassroomStatus::Closed);
    }

    public function archive(Classroom $classroom, User $actor): Classroom
    {
        return $this->transition($classroom, $actor, ClassroomStatus::Archived);
    }

    public function restore(Classroom $classroom, User $actor): Classroom
    {
        return $this->transition($classroom, $actor, ClassroomStatus::Draft);
    }

    private function transition(Classroom $classroom, User $actor, ClassroomStatus $status): Classroom
    {
        $this->ensureSameCompany($classroom);

        DB::transaction(function () use ($actor, $classroom, $status): void {
            $classroom->update([
                'status' => $status,
                'updated_by' => $actor->id,
            ]);
        }, 3);

        return $classroom->refresh();
    }

    private function currentCompany(): Company
    {
        $company = $this->companyContext->company();

        abort_unless($company instanceof Company, 403);

        return $company;
    }

    private function ensureSameCompany(Classroom $classroom): void
    {
        abort_unless($classroom->company_id === $this->companyContext->id(), 404);
    }
}
