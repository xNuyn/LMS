<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Modules\LMS\Enums\ClassroomInvitationStatus;
use Modules\LMS\Enums\ClassroomPosition;

#[Fillable(['company_id', 'classroom_id', 'email', 'token_hash', 'position_code', 'status', 'expires_at', 'accepted_by', 'accepted_at', 'created_by'])]
class ClassroomInvitation extends LmsModel
{
    protected $table = 'lms_classroom_invitations';

    protected $attributes = [
        'position_code' => 'student',
        'status' => 'pending',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position_code' => ClassroomPosition::class,
            'status' => ClassroomInvitationStatus::class,
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }
}
