<?php

namespace Modules\LMS\Services\Assessment;

use BackedEnum;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\Core\Support\CompanyContext;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Enums\QuizQuestionItemType;
use Modules\LMS\Models\QuestionBankQuestion;
use Modules\LMS\Models\QuestionVersion;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\QuizQuestionItem;
use Modules\LMS\Models\QuizSection;
use Modules\LMS\Models\QuizSetting;

class QuizMutationService
{
    public function __construct(private readonly CompanyContext $companyContext) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(User $actor, array $attributes): Quiz
    {
        return DB::transaction(function () use ($actor, $attributes): Quiz {
            $quiz = Quiz::query()->create([
                ...$this->quizAttributes($attributes),
                'company_id' => $this->currentCompany()->id,
                'status' => ContentStatus::Draft,
                'created_by' => $actor->id,
            ]);

            QuizSetting::query()->create([
                ...$this->settingAttributes($attributes),
                'company_id' => $quiz->company_id,
                'quiz_id' => $quiz->id,
            ]);
            $this->syncPrimarySeries($quiz, $attributes['series_id'] ?? null);

            return $quiz->refresh();
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Quiz $quiz, array $attributes): Quiz
    {
        $this->ensureSameCompany($quiz);

        DB::transaction(function () use ($attributes, $quiz): void {
            $quiz->update($this->quizAttributes($attributes));
            $quiz->settings()->updateOrCreate(
                ['quiz_id' => $quiz->id],
                [
                    ...$this->settingAttributes($attributes, $quiz),
                    'company_id' => $quiz->company_id,
                ],
            );
            $this->syncPrimarySeries($quiz, $attributes['series_id'] ?? null);
        }, 3);

        return $quiz->refresh();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createSection(Quiz $quiz, array $attributes): QuizSection
    {
        $this->ensureSameCompany($quiz);

        return DB::transaction(function () use ($attributes, $quiz): QuizSection {
            return QuizSection::query()->create([
                ...$attributes,
                'company_id' => $quiz->company_id,
                'quiz_id' => $quiz->id,
                'display_order' => $attributes['display_order'] ?? $this->nextSectionOrder($quiz),
            ]);
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateSection(Quiz $quiz, QuizSection $section, array $attributes): QuizSection
    {
        $this->ensureSameCompany($quiz);
        abort_unless($section->quiz_id === $quiz->id && $section->company_id === $quiz->company_id, 404);

        DB::transaction(function () use ($attributes, $section): void {
            $section->update([
                'title' => $attributes['title'],
            ]);
        }, 3);

        return $section->refresh();
    }

    /**
     * @param  array<int, array{id: string, display_order: int}>  $sections
     */
    public function reorderSections(Quiz $quiz, array $sections): void
    {
        $this->ensureSameCompany($quiz);

        DB::transaction(function () use ($quiz, $sections): void {
            foreach ($sections as $section) {
                QuizSection::query()
                    ->where('company_id', $quiz->company_id)
                    ->where('quiz_id', $quiz->id)
                    ->where('id', $section['id'])
                    ->update(['display_order' => $section['display_order']]);
            }
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createItem(Quiz $quiz, array $attributes): QuizQuestionItem
    {
        $this->ensureSameCompany($quiz);

        return DB::transaction(function () use ($attributes, $quiz): QuizQuestionItem {
            $item = QuizQuestionItem::query()->create([
                ...$this->itemAttributes($quiz, $attributes),
                'company_id' => $quiz->company_id,
                'quiz_id' => $quiz->id,
            ]);

            $this->syncFixedQuestionCount($quiz);

            return $item;
        }, 3);
    }

    /**
     * @param  array{section_id?: ?string, question_ids: list<string>, is_required: bool, skip_existing: bool}  $attributes
     * @return array{section: QuizSection, created_count: int, skipped_count: int}
     */
    public function createItemsFromQuestionBank(Quiz $quiz, array $attributes): array
    {
        $this->ensureSameCompany($quiz);

        return DB::transaction(function () use ($attributes, $quiz): array {
            $section = $this->resolveTargetSection($quiz, $attributes['section_id'] ?? null);
            $sectionId = $section->id;
            $existingQuestionIds = QuizQuestionItem::query()
                ->where('company_id', $quiz->company_id)
                ->where('quiz_id', $quiz->id)
                ->whereIn('question_id', $attributes['question_ids'])
                ->pluck('question_id')
                ->filter()
                ->all();
            $existingQuestionIds = array_fill_keys($existingQuestionIds, true);
            $nextOrder = $this->nextItemOrder($quiz, $sectionId);
            $created = 0;
            $skipped = 0;

            foreach ($attributes['question_ids'] as $questionId) {
                if (isset($existingQuestionIds[$questionId])) {
                    $skipped++;

                    continue;
                }

                $question = $this->questionForQuiz($quiz, $questionId);
                $questionVersion = $this->questionVersionForQuiz(
                    quiz: $quiz,
                    question: $question,
                    questionVersionId: null,
                );
                $snapshot = $questionVersion->getAttribute('snapshot_json');
                $snapshotPoints = is_array($snapshot) ? ($snapshot['points'] ?? null) : null;

                QuizQuestionItem::query()->create([
                    'company_id' => $quiz->company_id,
                    'quiz_id' => $quiz->id,
                    'section_id' => $sectionId,
                    'item_type' => QuizQuestionItemType::FixedQuestion->value,
                    'question_id' => $question->id,
                    'question_version_id' => $questionVersion->id,
                    'pool_filter_json' => null,
                    'draw_count' => null,
                    'display_order' => $nextOrder++,
                    'points' => $snapshotPoints ?? $question->points,
                    'is_required' => $attributes['is_required'],
                    'settings_json' => [],
                ]);

                $created++;
                $existingQuestionIds[$questionId] = true;
            }

            $this->syncFixedQuestionCount($quiz);

            return [
                'section' => $section,
                'created_count' => $created,
                'skipped_count' => $skipped,
            ];
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateItem(Quiz $quiz, QuizQuestionItem $item, array $attributes): QuizQuestionItem
    {
        $this->ensureSameCompany($quiz);
        $this->ensureItemBelongsToQuiz($quiz, $item);

        DB::transaction(function () use ($attributes, $item, $quiz): void {
            $item->update($this->itemAttributes($quiz, $attributes, $item));
            $this->syncFixedQuestionCount($quiz);
        }, 3);

        return $item->refresh();
    }

    /**
     * @param  array<int, array{id: string, section_id?: ?string, display_order: int}>  $items
     */
    public function reorderItems(Quiz $quiz, array $items): void
    {
        $this->ensureSameCompany($quiz);

        DB::transaction(function () use ($items, $quiz): void {
            foreach ($items as $item) {
                QuizQuestionItem::query()
                    ->where('company_id', $quiz->company_id)
                    ->where('quiz_id', $quiz->id)
                    ->where('id', $item['id'])
                    ->update([
                        'section_id' => $item['section_id'] ?? null,
                        'display_order' => $item['display_order'],
                    ]);
            }
        }, 3);
    }

    /**
     * @param  list<string>  $itemIds
     */
    public function deleteItems(Quiz $quiz, array $itemIds): int
    {
        $this->ensureSameCompany($quiz);

        return DB::transaction(function () use ($itemIds, $quiz): int {
            $items = QuizQuestionItem::query()
                ->where('company_id', $quiz->company_id)
                ->where('quiz_id', $quiz->id)
                ->whereIn('id', $itemIds)
                ->get(['id', 'section_id']);

            if ($items->isEmpty()) {
                return 0;
            }

            $sectionIds = $items
                ->pluck('section_id')
                ->unique()
                ->values()
                ->all();

            $deletedCount = QuizQuestionItem::query()
                ->where('company_id', $quiz->company_id)
                ->where('quiz_id', $quiz->id)
                ->whereIn('id', $items->pluck('id')->all())
                ->delete();

            foreach ($sectionIds as $sectionId) {
                $this->normalizeItemOrder($quiz, $sectionId);
            }

            $this->syncFixedQuestionCount($quiz);

            return $deletedCount;
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function quizAttributes(array $attributes): array
    {
        return [
            'title' => $attributes['title'],
            'description' => $attributes['description'] ?? null,
            'quiz_type' => $attributes['quiz_type'],
            'visibility' => $attributes['visibility'],
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function settingAttributes(array $attributes, ?Quiz $quiz = null): array
    {
        return [
            'time_limit_minutes' => $attributes['time_limit_minutes'] ?? null,
            'attempt_limit' => $attributes['attempt_limit'] ?? null,
            'available_from' => $attributes['available_from'] ?? null,
            'available_until' => $attributes['available_until'] ?? null,
            'shuffle_questions' => $attributes['shuffle_questions'] ?? false,
            'shuffle_choices' => $attributes['shuffle_choices'] ?? false,
            'randomize_sections' => $attributes['randomize_sections'] ?? false,
            'pass_score' => $attributes['pass_score'] ?? null,
            'grading_mode' => $attributes['grading_mode'],
            'question_selection_mode' => $attributes['question_selection_mode'],
            'question_count' => $this->questionCountSetting($attributes, $quiz),
            'show_result_policy' => $attributes['show_result_policy'],
            'review_policy_json' => $attributes['review_policy_json'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function questionCountSetting(array $attributes, ?Quiz $quiz): ?int
    {
        if (($attributes['question_selection_mode'] ?? null) !== 'fixed') {
            $questionCount = $attributes['question_count'] ?? null;

            return $questionCount === null || $questionCount === '' ? null : (int) $questionCount;
        }

        if (! $quiz instanceof Quiz) {
            return null;
        }

        $count = $this->fixedQuestionItemCount($quiz);

        return $count > 0 ? $count : null;
    }

    private function syncPrimarySeries(Quiz $quiz, mixed $seriesId): void
    {
        $seriesId = is_string($seriesId) && $seriesId !== '' ? $seriesId : null;

        DB::table('lms_content_series_quizzes')
            ->where('company_id', $quiz->company_id)
            ->where('quiz_id', $quiz->id)
            ->where('is_primary', true)
            ->update([
                'is_primary' => false,
                'updated_at' => now(),
            ]);

        if ($seriesId === null) {
            return;
        }

        $seriesExists = DB::table('lms_content_series')
            ->where('company_id', $quiz->company_id)
            ->where('id', $seriesId)
            ->exists();

        if (! $seriesExists) {
            throw ValidationException::withMessages([
                'series_id' => __('validation.exists', ['attribute' => 'series']),
            ]);
        }

        $now = now();
        $existingLink = DB::table('lms_content_series_quizzes')
            ->where('series_id', $seriesId)
            ->where('quiz_id', $quiz->id)
            ->exists();

        if ($existingLink) {
            DB::table('lms_content_series_quizzes')
                ->where('series_id', $seriesId)
                ->where('quiz_id', $quiz->id)
                ->update([
                    'is_primary' => true,
                    'updated_at' => $now,
                ]);

            return;
        }

        DB::table('lms_content_series_quizzes')->insert([
            'id' => (string) Str::uuid(),
            'company_id' => $quiz->company_id,
            'series_id' => $seriesId,
            'quiz_id' => $quiz->id,
            'display_order' => 0,
            'is_primary' => true,
            'question_count' => null,
            'metadata_json' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function itemAttributes(Quiz $quiz, array $attributes, ?QuizQuestionItem $existingItem = null): array
    {
        $sectionId = $attributes['section_id'] ?? null;
        $itemType = $attributes['item_type'];

        if ($sectionId !== null) {
            $this->ensureSectionBelongsToQuiz($quiz, (string) $sectionId);
        }

        if ($itemType === QuizQuestionItemType::QuestionPool->value) {
            return [
                'section_id' => $sectionId,
                'item_type' => $itemType,
                'question_id' => null,
                'question_version_id' => null,
                'pool_filter_json' => $attributes['pool_filter_json'],
                'draw_count' => $attributes['draw_count'],
                'display_order' => $attributes['display_order'] ?? $this->nextItemOrder($quiz, $sectionId),
                'points' => $attributes['points'] ?? null,
                'is_required' => $attributes['is_required'],
                'settings_json' => $attributes['settings_json'] ?? [],
            ];
        }

        $question = $this->questionForQuiz($quiz, (string) $attributes['question_id']);
        $this->ensureQuestionIsNotAlreadyInQuiz($quiz, $question->id, $existingItem?->id);

        $questionVersion = $this->questionVersionForQuiz(
            quiz: $quiz,
            question: $question,
            questionVersionId: $attributes['question_version_id'] ?? null,
        );

        $snapshot = $questionVersion->getAttribute('snapshot_json');
        $snapshotPoints = is_array($snapshot) ? ($snapshot['points'] ?? null) : null;

        return [
            'section_id' => $sectionId,
            'item_type' => $itemType,
            'question_id' => $question->id,
            'question_version_id' => $questionVersion->id,
            'pool_filter_json' => null,
            'draw_count' => null,
            'display_order' => $attributes['display_order'] ?? $this->nextItemOrder($quiz, $sectionId),
            'points' => $attributes['points'] ?? $snapshotPoints ?? $question->points,
            'is_required' => $attributes['is_required'],
            'settings_json' => $attributes['settings_json'] ?? [],
        ];
    }

    private function questionForQuiz(Quiz $quiz, string $questionId): QuestionBankQuestion
    {
        $question = QuestionBankQuestion::query()
            ->where('company_id', $quiz->company_id)
            ->where('id', $questionId)
            ->firstOrFail();

        if ($this->enumValue($question->getAttribute('status')) !== ContentStatus::Published->value) {
            throw ValidationException::withMessages([
                'question_id' => 'Only published questions can be added to a quiz.',
            ]);
        }

        return $question;
    }

    private function ensureQuestionIsNotAlreadyInQuiz(Quiz $quiz, string $questionId, ?string $ignoreItemId = null): void
    {
        $query = QuizQuestionItem::query()
            ->where('company_id', $quiz->company_id)
            ->where('quiz_id', $quiz->id)
            ->where('question_id', $questionId);

        if ($ignoreItemId !== null) {
            $query->where('id', '!=', $ignoreItemId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'question_id' => 'This question has already been added to the quiz.',
            ]);
        }
    }

    private function questionVersionForQuiz(Quiz $quiz, QuestionBankQuestion $question, mixed $questionVersionId): QuestionVersion
    {
        $query = QuestionVersion::query()
            ->where('company_id', $quiz->company_id)
            ->where('question_id', $question->id);

        if ($questionVersionId !== null) {
            return $query->where('id', $questionVersionId)->firstOrFail();
        }

        $version = $query->latest('version_no')->first();

        if (! $version instanceof QuestionVersion) {
            throw ValidationException::withMessages([
                'question_version_id' => 'A published question version is required before adding it to a quiz.',
            ]);
        }

        return $version;
    }

    private function nextSectionOrder(Quiz $quiz): int
    {
        return (int) QuizSection::query()
            ->where('quiz_id', $quiz->id)
            ->max('display_order') + 1;
    }

    private function resolveTargetSection(Quiz $quiz, mixed $sectionId): QuizSection
    {
        if ($sectionId !== null) {
            $this->ensureSectionBelongsToQuiz($quiz, (string) $sectionId);

            return QuizSection::query()
                ->where('company_id', $quiz->company_id)
                ->where('quiz_id', $quiz->id)
                ->where('id', $sectionId)
                ->firstOrFail();
        }

        $section = QuizSection::query()
            ->where('company_id', $quiz->company_id)
            ->where('quiz_id', $quiz->id)
            ->orderBy('display_order')
            ->first();

        if ($section instanceof QuizSection) {
            return $section;
        }

        return QuizSection::query()->create([
            'company_id' => $quiz->company_id,
            'quiz_id' => $quiz->id,
            'title' => 'Phần 1',
            'display_order' => $this->nextSectionOrder($quiz),
        ]);
    }

    private function nextItemOrder(Quiz $quiz, mixed $sectionId): int
    {
        return (int) QuizQuestionItem::query()
            ->where('quiz_id', $quiz->id)
            ->where('section_id', $sectionId)
            ->max('display_order') + 1;
    }

    private function normalizeItemOrder(Quiz $quiz, mixed $sectionId): void
    {
        QuizQuestionItem::query()
            ->where('company_id', $quiz->company_id)
            ->where('quiz_id', $quiz->id)
            ->when(
                $sectionId === null,
                fn ($query) => $query->whereNull('section_id'),
                fn ($query) => $query->where('section_id', $sectionId),
            )
            ->orderBy('display_order')
            ->orderBy('id')
            ->get(['id'])
            ->each(function (QuizQuestionItem $item, int $index): void {
                $item->update(['display_order' => $index + 1]);
            });
    }

    private function syncFixedQuestionCount(Quiz $quiz): void
    {
        $settings = QuizSetting::query()
            ->where('company_id', $quiz->company_id)
            ->where('quiz_id', $quiz->id)
            ->first();

        if (! $settings instanceof QuizSetting || $settings->question_selection_mode !== 'fixed') {
            return;
        }

        $count = $this->fixedQuestionItemCount($quiz);

        $settings->update([
            'question_count' => $count > 0 ? $count : null,
        ]);
    }

    private function fixedQuestionItemCount(Quiz $quiz): int
    {
        return QuizQuestionItem::query()
            ->where('company_id', $quiz->company_id)
            ->where('quiz_id', $quiz->id)
            ->where('item_type', QuizQuestionItemType::FixedQuestion->value)
            ->count();
    }

    private function currentCompany(): Company
    {
        $company = $this->companyContext->company();

        abort_unless($company instanceof Company, 403);

        return $company;
    }

    private function ensureSameCompany(Quiz $quiz): void
    {
        abort_unless($quiz->company_id === $this->companyContext->id(), 404);
    }

    private function ensureSectionBelongsToQuiz(Quiz $quiz, string $sectionId): void
    {
        abort_unless(QuizSection::query()
            ->where('company_id', $quiz->company_id)
            ->where('quiz_id', $quiz->id)
            ->where('id', $sectionId)
            ->exists(), 404);
    }

    private function ensureItemBelongsToQuiz(Quiz $quiz, QuizQuestionItem $item): void
    {
        abort_unless($item->company_id === $quiz->company_id && $item->quiz_id === $quiz->id, 404);
    }

    private function enumValue(mixed $value): mixed
    {
        return $value instanceof BackedEnum ? $value->value : $value;
    }
}
