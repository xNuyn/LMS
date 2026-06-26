<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['company_id', 'user_id', 'course_id', 'lesson_id', 'classroom_id', 'body_md', 'metadata_json'])]
class Note extends LmsModel
{
    use SoftDeletes;

    protected $table = 'lms_notes';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata_json' => 'array',
        ];
    }
}
