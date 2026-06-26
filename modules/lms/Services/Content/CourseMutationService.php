<?php

namespace Modules\LMS\Services\Content;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\Core\Support\CompanyContext;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Models\Course;
use Modules\LMS\Services\Media\MediaLibraryService;

class CourseMutationService
{
    public function __construct(
        private readonly CompanyContext $companyContext,
        private readonly MediaLibraryService $mediaLibrary,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(User $actor, array $attributes): Course
    {
        $attributes = $this->prepareCourseAttributes($actor, $attributes);

        return DB::transaction(function () use ($actor, $attributes): Course {
            return Course::query()->create([
                ...$attributes,
                'company_id' => $this->currentCompany()->id,
                'status' => ContentStatus::Draft,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Course $course, User $actor, array $attributes): Course
    {
        $this->ensureSameCompany($course);
        $attributes = $this->prepareCourseAttributes($actor, $attributes);

        DB::transaction(function () use ($course, $actor, $attributes): void {
            $course->update([
                ...$attributes,
                'updated_by' => $actor->id,
            ]);
        }, 3);

        return $course->refresh();
    }

    public function archive(Course $course, User $actor): Course
    {
        $this->ensureSameCompany($course);

        DB::transaction(function () use ($course, $actor): void {
            $course->update([
                'status' => ContentStatus::Archived,
                'archived_at' => now(),
                'updated_by' => $actor->id,
            ]);
        }, 3);

        return $course->refresh();
    }

    public function restore(Course $course, User $actor): Course
    {
        $this->ensureSameCompany($course);

        DB::transaction(function () use ($course, $actor): void {
            $course->update([
                'status' => ContentStatus::Draft,
                'archived_at' => null,
                'updated_by' => $actor->id,
            ]);
        }, 3);

        return $course->refresh();
    }

    private function currentCompany(): Company
    {
        $company = $this->companyContext->company();

        abort_unless($company instanceof Company, 403);

        return $company;
    }

    private function ensureSameCompany(Course $course): void
    {
        abort_unless($course->company_id === $this->companyContext->id(), 404);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function prepareCourseAttributes(User $actor, array $attributes): array
    {
        $coverImage = $attributes['cover_image'] ?? null;

        unset($attributes['cover_image']);

        if ($coverImage instanceof UploadedFile) {
            $asset = $this->mediaLibrary->upload($actor, $coverImage, [
                'asset_type' => 'image',
                'title' => trim((string) ($attributes['title'] ?? 'Course cover')),
                'metadata_json' => [
                    'purpose' => 'course_cover',
                ],
            ]);

            $attributes['cover_media_id'] = $asset->id;
        }

        return $attributes;
    }
}
