<?php

namespace Modules\LMS\Policies;

use Modules\Core\Enums\Permission;
use Modules\Core\Models\User;
use Modules\LMS\Enums\SubmissionStatus;
use Modules\LMS\Models\Submission;
use Modules\LMS\Policies\Concerns\AuthorizesLmsClassroomScope;

class SubmissionPolicy
{
    use AuthorizesLmsClassroomScope;

    public function view(User $user, Submission $submission): bool
    {
        return $this->ownsLearnerVisibleClassroomScopedRecord($user, $submission->learner_id, $submission->classroom_id)
            || $this->canAccessCompanyModel($user, $submission, Permission::LmsGradeManage);
    }

    public function update(User $user, Submission $submission): bool
    {
        return $this->ownsLearnerVisibleClassroomScopedRecord($user, $submission->learner_id, $submission->classroom_id)
            && in_array($submission->getAttribute('status'), [SubmissionStatus::Draft, SubmissionStatus::Returned], true);
    }

    public function submit(User $user, Submission $submission): bool
    {
        return $this->update($user, $submission);
    }

    public function cancel(User $user, Submission $submission): bool
    {
        return $this->ownsLearnerVisibleClassroomScopedRecord($user, $submission->learner_id, $submission->classroom_id)
            && in_array($submission->getAttribute('status'), [SubmissionStatus::Draft, SubmissionStatus::Submitted], true);
    }
}
