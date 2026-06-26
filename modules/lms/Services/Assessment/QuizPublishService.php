<?php

namespace Modules\LMS\Services\Assessment;

use BackedEnum;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Core\Models\User;
use Modules\Core\Support\CompanyContext;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Enums\QuizQuestionItemType;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\QuizQuestionItem;
use Modules\LMS\Models\QuizSection;
use Modules\LMS\Models\QuizVersion;

class QuizPublishService
{
    public function __construct(private readonly CompanyContext $companyContext) {}

    public function publish(Quiz $quiz, User $actor): QuizVersion
    {
        $this->ensureSameCompany($quiz);
        $this->loadSnapshotRelations($quiz);
        $this->syncDerivedFixedQuestionCount($quiz);
        $this->loadSnapshotRelations($quiz);
        $this->validatePublishChecklist($quiz);
        $snapshot = $this->snapshot($quiz);

        if ($quiz->getAttribute('status') === ContentStatus::Published && ! $this->hasUnpublishedChanges($quiz, $snapshot)) {
            throw ValidationException::withMessages([
                'quiz' => __('lms::quizzes/show.publish.errors.no_unpublished_changes'),
            ]);
        }

        return DB::transaction(function () use ($actor, $quiz, $snapshot): QuizVersion {
            $version = QuizVersion::query()->create([
                'company_id' => $quiz->company_id,
                'quiz_id' => $quiz->id,
                'version_no' => $this->nextVersionNumber($quiz),
                'snapshot_json' => $snapshot,
                'created_by' => $actor->id,
                'created_at' => now(),
            ]);

            $quiz->update([
                'status' => ContentStatus::Published,
                'published_at' => $version->created_at,
            ]);

            return $version;
        }, 3);
    }

    /**
     * @return array<string, mixed>
     */
    public function snapshot(Quiz $quiz): array
    {
        $this->loadSnapshotRelations($quiz);

        return [
            'quiz' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'description' => $quiz->description,
                'quiz_type' => $this->enumValue($quiz->quiz_type),
                'visibility' => $quiz->visibility,
            ],
            'settings' => $quiz->settings?->toArray(),
            'sections' => $quiz->sections
                ->sortBy('display_order')
                ->map(fn (QuizSection $section): array => [
                    'id' => $section->id,
                    'title' => $section->title,
                    'display_order' => $section->display_order,
                ])
                ->values()
                ->all(),
            'items' => $quiz->items
                ->sortBy('display_order')
                ->map(fn (QuizQuestionItem $item): array => [
                    'id' => $item->id,
                    'section_id' => $item->section_id,
                    'item_type' => $this->enumValue($item->item_type),
                    'question_id' => $item->question_id,
                    'question_version_id' => $item->question_version_id,
                    'question_snapshot' => $item->questionVersion?->snapshot_json,
                    'pool_filter_json' => $item->pool_filter_json,
                    'draw_count' => $item->draw_count,
                    'display_order' => $item->display_order,
                    'points' => $item->points,
                    'is_required' => $item->is_required,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * @param  array<string, mixed>|null  $snapshot
     */
    public function hasUnpublishedChanges(Quiz $quiz, ?array $snapshot = null): bool
    {
        $latestVersion = QuizVersion::query()
            ->where('company_id', $quiz->company_id)
            ->where('quiz_id', $quiz->id)
            ->latest('version_no')
            ->first();

        if (! $latestVersion instanceof QuizVersion) {
            return true;
        }

        return ! $this->snapshotsMatch($snapshot ?? $this->snapshot($quiz), $latestVersion->snapshot_json);
    }

    /**
     * @param  array<string, mixed>  $left
     */
    public function snapshotsMatch(array $left, mixed $right): bool
    {
        if (! is_array($right)) {
            return false;
        }

        return $this->canonicalSnapshot($left) === $this->canonicalSnapshot($right);
    }

    private function validatePublishChecklist(Quiz $quiz): void
    {
        if ($quiz->items->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => __('lms::quizzes/show.publish.errors.missing_items'),
            ]);
        }

        $settings = $quiz->settings;

        if ($settings?->question_selection_mode !== 'fixed') {
            return;
        }

        $fixedQuestionCount = $quiz->items
            ->where('item_type', QuizQuestionItemType::FixedQuestion)
            ->count();

        if ($settings->question_count !== $fixedQuestionCount) {
            throw ValidationException::withMessages([
                'question_count' => __('lms::quizzes/show.publish.errors.question_count_mismatch'),
            ]);
        }
    }

    private function syncDerivedFixedQuestionCount(Quiz $quiz): void
    {
        $settings = $quiz->settings;

        if ($settings?->question_selection_mode !== 'fixed') {
            return;
        }

        $fixedQuestionCount = $quiz->items
            ->where('item_type', QuizQuestionItemType::FixedQuestion)
            ->count();
        $questionCount = $fixedQuestionCount > 0 ? $fixedQuestionCount : null;

        if ($settings->question_count === $questionCount) {
            return;
        }

        $settings->update(['question_count' => $questionCount]);
        $quiz->unsetRelation('settings');
    }

    /**
     * @param  array<mixed>  $snapshot
     * @return array<mixed>
     */
    private function canonicalSnapshot(array $snapshot): array
    {
        if (array_is_list($snapshot)) {
            return array_map(
                fn (mixed $value): mixed => is_array($value) ? $this->canonicalSnapshot($value) : $value,
                $snapshot,
            );
        }

        ksort($snapshot);

        foreach ($snapshot as $key => $value) {
            if (is_array($value)) {
                $snapshot[$key] = $this->canonicalSnapshot($value);
            }
        }

        return $snapshot;
    }

    private function loadSnapshotRelations(Quiz $quiz): void
    {
        $quiz->loadMissing([
            'settings',
            'sections',
            'items.questionVersion',
        ]);
    }

    private function nextVersionNumber(Quiz $quiz): int
    {
        return (int) QuizVersion::query()
            ->where('quiz_id', $quiz->id)
            ->max('version_no') + 1;
    }

    private function ensureSameCompany(Quiz $quiz): void
    {
        abort_unless($quiz->company_id === $this->companyContext->id(), 404);
    }

    private function enumValue(mixed $value): mixed
    {
        return $value instanceof BackedEnum ? $value->value : $value;
    }
}
