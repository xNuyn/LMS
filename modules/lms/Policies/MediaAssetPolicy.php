<?php

namespace Modules\LMS\Policies;

use Modules\Core\Enums\Permission;
use Modules\Core\Models\User;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Models\MediaAsset;
use Modules\LMS\Models\QuizAttempt;
use Modules\LMS\Models\SubmissionFile;
use Modules\LMS\Policies\Concerns\AuthorizesLmsCompanyScope;

class MediaAssetPolicy
{
    use AuthorizesLmsCompanyScope;

    public function viewAny(User $user): bool
    {
        return $this->hasPermission($user, Permission::LmsContentView)
            || $this->hasPermission($user, Permission::LmsMediaManage);
    }

    public function view(User $user, MediaAsset $asset): bool
    {
        return (
            $this->sameCompanyOrSuperAdmin($user, $asset)
            && (
                $this->hasPermission($user, Permission::LmsContentView)
                || $this->hasPermission($user, Permission::LmsMediaManage)
            )
        )
            || $this->hasLearnerSubmissionFile($user, $asset)
            || $this->hasReviewerSubmissionFile($user, $asset)
            || $this->hasLearnerAttemptMedia($user, $asset);
    }

    public function create(User $user): bool
    {
        return $this->canCreateForCompany($user, Permission::LmsMediaManage);
    }

    public function update(User $user, MediaAsset $asset): bool
    {
        return $this->canAccessCompanyModel($user, $asset, Permission::LmsMediaManage);
    }

    public function delete(User $user, MediaAsset $asset): bool
    {
        return $this->canAccessCompanyModel($user, $asset, Permission::LmsMediaManage);
    }

    private function hasLearnerSubmissionFile(User $user, MediaAsset $asset): bool
    {
        if ($asset->uploaded_by !== $user->id) {
            return false;
        }

        return SubmissionFile::query()
            ->join('lms_submissions', 'lms_submissions.id', '=', 'lms_submission_files.submission_id')
            ->join('lms_classroom_members', function ($join) use ($user): void {
                $join->on('lms_classroom_members.classroom_id', '=', 'lms_submissions.classroom_id')
                    ->where('lms_classroom_members.user_id', $user->id)
                    ->where('lms_classroom_members.position_code', ClassroomPosition::Student->value)
                    ->where('lms_classroom_members.status', ClassroomMemberStatus::Active->value);
            })
            ->where('lms_submission_files.company_id', $asset->company_id)
            ->where('lms_submission_files.media_asset_id', $asset->id)
            ->where('lms_submissions.learner_id', $user->id)
            ->exists();
    }

    private function hasReviewerSubmissionFile(User $user, MediaAsset $asset): bool
    {
        if (! $this->sameCompanyOrSuperAdmin($user, $asset)) {
            return false;
        }

        return SubmissionFile::query()
            ->join('lms_submissions', 'lms_submissions.id', '=', 'lms_submission_files.submission_id')
            ->join('lms_classroom_members', function ($join) use ($user): void {
                $join->on('lms_classroom_members.classroom_id', '=', 'lms_submissions.classroom_id')
                    ->where('lms_classroom_members.user_id', $user->id)
                    ->whereIn('lms_classroom_members.position_code', [
                        ClassroomPosition::Teacher->value,
                        ClassroomPosition::AssistantTeacher->value,
                        ClassroomPosition::Supervisor->value,
                    ])
                    ->where('lms_classroom_members.status', ClassroomMemberStatus::Active->value);
            })
            ->where('lms_submission_files.company_id', $asset->company_id)
            ->where('lms_submission_files.media_asset_id', $asset->id)
            ->exists();
    }

    private function hasLearnerAttemptMedia(User $user, MediaAsset $asset): bool
    {
        return QuizAttempt::query()
            ->where('company_id', $asset->company_id)
            ->where('learner_id', $user->id)
            ->get(['quiz_snapshot_json'])
            ->contains(fn (QuizAttempt $attempt): bool => $this->snapshotContainsMediaAsset(
                $attempt->getAttribute('quiz_snapshot_json'),
                (string) $asset->id,
            ));
    }

    private function snapshotContainsMediaAsset(mixed $snapshot, string $assetId): bool
    {
        if (! is_array($snapshot)) {
            return false;
        }

        $items = $snapshot['items'] ?? [];

        if (! is_array($items)) {
            return false;
        }

        foreach ($items as $item) {
            $mediaItems = data_get($item, 'question_snapshot.stimulus_json.media', []);

            if (! is_array($mediaItems)) {
                continue;
            }

            foreach ($mediaItems as $mediaItem) {
                if (is_array($mediaItem) && ($mediaItem['media_asset_id'] ?? null) === $assetId) {
                    return true;
                }
            }
        }

        return false;
    }
}
