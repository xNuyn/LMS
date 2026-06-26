<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['company_id', 'submission_id', 'grade_id', 'rubric_id', 'criterion_scores_json', 'total_score', 'review_md', 'reviewed_by', 'reviewed_at'])]
class SubmissionReview extends LmsModel
{
    protected $table = 'lms_submission_reviews';

    /**
     * @return BelongsTo<Rubric, $this>
     */
    public function rubric(): BelongsTo
    {
        return $this->belongsTo(Rubric::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'criterion_scores_json' => 'array',
            'total_score' => 'decimal:2',
            'reviewed_at' => 'datetime',
        ];
    }
}
