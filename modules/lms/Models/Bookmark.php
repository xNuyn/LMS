<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['company_id', 'user_id', 'course_id', 'lesson_id', 'classroom_id', 'title', 'metadata_json'])]
class Bookmark extends LmsModel
{
    protected $table = 'lms_bookmarks';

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
