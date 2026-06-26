<?php

namespace Modules\LMS\Http\Requests\ClassroomGradebook;

class RequestSubmissionRevisionRequest extends ReturnSubmissionReviewRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'feedback_md' => ['required', 'string'],
        ];
    }
}
