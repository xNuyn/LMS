<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['company_id', 'rubric_id', 'title', 'description', 'max_score', 'display_order', 'levels_json'])]
class RubricCriterion extends LmsModel
{
    protected $table = 'lms_rubric_criteria';

    protected $attributes = [
        'display_order' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'max_score' => 'decimal:2',
            'display_order' => 'integer',
            'levels_json' => 'array',
        ];
    }
}
