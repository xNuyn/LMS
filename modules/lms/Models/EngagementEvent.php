<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['company_id', 'classroom_id', 'user_id', 'event_type', 'source_type', 'source_id', 'occurred_at', 'metadata_json'])]
class EngagementEvent extends LmsModel
{
    protected $table = 'lms_engagement_events';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'metadata_json' => 'array',
        ];
    }
}
