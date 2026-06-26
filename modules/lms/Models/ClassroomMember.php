<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Core\Models\User;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomPosition;

#[Fillable(['company_id', 'classroom_id', 'user_id', 'student_code', 'position_code', 'status', 'source', 'invited_by', 'joined_at', 'left_at'])]
class ClassroomMember extends LmsModel
{
    protected $table = 'lms_classroom_members';

    protected $attributes = [
        'position_code' => 'student',
        'status' => 'invited',
        'source' => 'manual',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position_code' => ClassroomPosition::class,
            'status' => ClassroomMemberStatus::class,
            'joined_at' => 'datetime',
            'left_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
