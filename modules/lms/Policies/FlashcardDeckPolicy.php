<?php

namespace Modules\LMS\Policies;

use Modules\Core\Enums\Permission;
use Modules\Core\Models\User;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Models\FlashcardDeck;
use Modules\LMS\Policies\Concerns\AuthorizesLmsCompanyScope;

class FlashcardDeckPolicy
{
    use AuthorizesLmsCompanyScope;

    public function viewAny(User $user): bool
    {
        return $this->hasPermission($user, Permission::LmsContentView);
    }

    public function view(User $user, FlashcardDeck $deck): bool
    {
        return $this->canAccessCompanyModel($user, $deck, Permission::LmsContentView);
    }

    public function create(User $user): bool
    {
        return $this->canCreateForCompany($user, Permission::LmsContentCreate);
    }

    public function update(User $user, FlashcardDeck $deck): bool
    {
        return $deck->getAttribute('status') !== ContentStatus::Archived
            && $this->canAccessCompanyModel($user, $deck, Permission::LmsContentUpdate);
    }

    public function publish(User $user, FlashcardDeck $deck): bool
    {
        return $deck->getAttribute('status') !== ContentStatus::Archived
            && $this->canAccessCompanyModel($user, $deck, Permission::LmsContentPublish);
    }

    public function archive(User $user, FlashcardDeck $deck): bool
    {
        return $deck->getAttribute('status') !== ContentStatus::Archived
            && $this->canAccessCompanyModel($user, $deck, Permission::LmsContentArchive);
    }
}
