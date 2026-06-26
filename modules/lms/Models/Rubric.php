<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['company_id', 'assignment_id', 'title', 'description', 'max_score', 'status', 'created_by'])]
class Rubric extends LmsModel
{
    use SoftDeletes;

    protected $table = 'lms_rubrics';

    protected $attributes = [
        'status' => 'draft',
    ];

    /**
     * @return HasMany<RubricCriterion, $this>
     */
    public function criteria(): HasMany
    {
        return $this->hasMany(RubricCriterion::class)->orderBy('display_order');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'max_score' => 'decimal:2',
        ];
    }
}
