<?php

namespace Modules\LMS\Policies;

use Modules\Core\Enums\Permission;
use Modules\Core\Models\User;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Models\QuestionBankQuestion;
use Modules\LMS\Policies\Concerns\AuthorizesLmsCompanyScope;

class QuestionBankQuestionPolicy
{
    use AuthorizesLmsCompanyScope;

    public function viewAny(User $user): bool
    {
        return $this->hasPermission($user, Permission::LmsContentView);
    }

    public function view(User $user, QuestionBankQuestion $question): bool
    {
        return $this->canAccessCompanyModel($user, $question, Permission::LmsContentView);
    }

    public function create(User $user): bool
    {
        return $this->canCreateForCompany($user, Permission::LmsContentCreate);
    }

    public function update(User $user, QuestionBankQuestion $question): bool
    {
        return $question->getAttribute('status') === ContentStatus::Draft
            && $this->canAccessCompanyModel($user, $question, Permission::LmsContentUpdate);
    }

    public function publish(User $user, QuestionBankQuestion $question): bool
    {
        return $question->getAttribute('status') === ContentStatus::Draft
            && $this->canAccessCompanyModel($user, $question, Permission::LmsContentPublish);
    }

    public function archive(User $user, QuestionBankQuestion $question): bool
    {
        return $question->getAttribute('status') !== ContentStatus::Archived
            && $this->canAccessCompanyModel($user, $question, Permission::LmsContentArchive);
    }
}
