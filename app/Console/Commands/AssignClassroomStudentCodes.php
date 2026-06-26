<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomMember;

#[Signature('lms:assign-student-codes {--classroom= : Classroom UUID or code to repair} {--overwrite : Regenerate existing student codes}')]
#[Description('Backfill classroom student codes for existing classroom members')]
class AssignClassroomStudentCodes extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $classroomFilter = $this->option('classroom');
        $overwrite = (bool) $this->option('overwrite');

        $classrooms = Classroom::query()
            ->when(
                is_string($classroomFilter) && $classroomFilter !== '',
                fn (Builder $query) => $query->where(
                    fn (Builder $nested) => Str::isUuid($classroomFilter)
                        ? $nested->whereKey($classroomFilter)->orWhere('code', $classroomFilter)
                        : $nested->where('code', $classroomFilter),
                ),
            )
            ->orderBy('code')
            ->get(['id', 'code', 'name']);

        if ($classrooms->isEmpty()) {
            $this->warn('No classrooms matched the given filter.');

            return self::SUCCESS;
        }

        $totalAssigned = 0;

        foreach ($classrooms as $classroom) {
            $assigned = DB::transaction(function () use ($classroom, $overwrite): int {
                if ($overwrite) {
                    ClassroomMember::query()
                        ->where('classroom_id', $classroom->id)
                        ->where('position_code', ClassroomPosition::Student)
                        ->update(['student_code' => null]);
                }

                $members = ClassroomMember::query()
                    ->where('classroom_id', $classroom->id)
                    ->where('position_code', ClassroomPosition::Student)
                    ->orderBy('joined_at')
                    ->orderBy('created_at')
                    ->orderBy('id')
                    ->get(['id', 'student_code']);

                $existingCodes = $this->existingStudentCodes();

                $nextNumber = 1;
                $assigned = 0;

                foreach ($members as $member) {
                    if (! $overwrite && is_string($member->student_code) && trim($member->student_code) !== '') {
                        continue;
                    }

                    do {
                        $studentCode = $this->studentCode($nextNumber);
                        $nextNumber++;
                    } while (in_array($studentCode, $existingCodes, true));

                    $member->forceFill(['student_code' => $studentCode])->save();
                    $existingCodes[] = $studentCode;
                    $assigned++;
                }

                return $assigned;
            }, 3);

            $totalAssigned += $assigned;
            $this->line("{$classroom->code}: assigned {$assigned} student code(s).");
        }

        $this->info("Assigned {$totalAssigned} student code(s).");

        return self::SUCCESS;
    }

    private function studentCode(int $number): string
    {
        // TODO: Replace this simple sequential code with the advanced student-code generator.
        return 'STU-'.str_pad((string) $number, 3, '0', STR_PAD_LEFT);
    }

    /**
     * @return list<string>
     */
    private function existingStudentCodes(): array
    {
        return array_values(ClassroomMember::query()
            ->whereNotNull('student_code')
            ->pluck('student_code')
            ->filter(fn (mixed $code): bool => is_string($code) && trim($code) !== '')
            ->values()
            ->all());
    }
}
