<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\LMS\Enums\ClassroomStatus;

#[Fillable(['company_id', 'name', 'code', 'description', 'status', 'starts_at', 'ends_at', 'created_by', 'updated_by'])]
class Classroom extends LmsModel
{
    use SoftDeletes;

    protected $table = 'lms_classrooms';

    protected $attributes = [
        'status' => 'draft',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ClassroomStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<ClassroomMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(ClassroomMember::class);
    }

    /**
     * @return HasMany<ClassroomCourse, $this>
     */
    public function curriculumItems(): HasMany
    {
        return $this->hasMany(ClassroomCourse::class);
    }

    /**
     * @return HasMany<ClassroomAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(ClassroomAssignment::class);
    }
}
