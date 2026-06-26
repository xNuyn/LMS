<?php

namespace Modules\LMS\Services\Assessment;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Modules\LMS\Enums\QuestionType;
use Modules\LMS\Models\QuizAttempt;
use Modules\LMS\Models\QuizAttemptAnswer;

class QuizScoringService
{
    public function score(QuizAttempt $attempt): QuizAttempt
    {
        return DB::transaction(function () use ($attempt): QuizAttempt {
            $lockedAttempt = QuizAttempt::query()
                ->whereKey($attempt->id)
                ->lockForUpdate()
                ->firstOrFail();
            $settingsSnapshot = $this->arrayAttribute($lockedAttempt, 'settings_snapshot_json');
            $itemsById = $this->selectedItemsById($lockedAttempt);
            $gradingMode = (string) data_get($settingsSnapshot, 'grading_mode', 'auto');
            $totalScore = 0.0;
            $maxScore = 0.0;
            $hasPendingManual = $gradingMode === 'manual';

            $answers = $lockedAttempt->answers()
                ->lockForUpdate()
                ->orderBy('display_order')
                ->get();

            foreach ($answers as $answer) {
                $answerMaxScore = $this->maxScoreForAnswer($answer, $itemsById);
                $result = $this->scoreAnswer($answer, $gradingMode, $answerMaxScore);
                $hasPendingManual = $hasPendingManual || $result['pending'];
                $totalScore += $result['score'] ?? 0.0;
                $maxScore += $answerMaxScore;

                $answer->update([
                    'is_correct' => $result['isCorrect'],
                    'score' => $result['score'] === null ? null : $this->roundScore($result['score']),
                    'max_score' => $this->roundScore($answerMaxScore),
                    'feedback_md' => null,
                ]);
            }

            $score = $hasPendingManual ? null : $this->roundScore($totalScore);

            $lockedAttempt->update([
                'score' => $score,
                'max_score' => $this->roundScore($maxScore),
                'passed' => $this->passed($score, $settingsSnapshot),
            ]);

            return $lockedAttempt->refresh();
        }, 3);
    }

    /**
     * @return array{score: float|null, isCorrect: bool|null, pending: bool}
     */
    private function scoreAnswer(QuizAttemptAnswer $answer, string $gradingMode, float $maxScore): array
    {
        if ($gradingMode === 'manual' || $this->isManualQuestion($answer)) {
            return ['score' => null, 'isCorrect' => null, 'pending' => true];
        }

        $questionType = QuestionType::tryFrom($answer->question_type);
        $promptSnapshot = $this->arrayAttribute($answer, 'prompt_snapshot_json');
        $answerPayload = $this->arrayAttribute($answer, 'answer_json');
        $correctAnswer = data_get($promptSnapshot, 'correct_answer_json');

        if (! is_array($answerPayload) || ! is_array($correctAnswer)) {
            return ['score' => 0.0, 'isCorrect' => false, 'pending' => false];
        }

        $isCorrect = match ($questionType) {
            QuestionType::SingleChoice, QuestionType::Listening => $this->matchesChoice($answerPayload, $correctAnswer),
            QuestionType::MultipleChoice => $this->matchesMultipleChoice($answerPayload, $correctAnswer),
            QuestionType::TrueFalse => $this->matchesTrueFalse($answerPayload, $correctAnswer),
            QuestionType::ShortAnswer, QuestionType::FillBlank => $this->matchesAcceptedText($answer, $answerPayload, $correctAnswer),
            QuestionType::Numeric => $this->matchesNumeric($answer, $answerPayload, $correctAnswer),
            QuestionType::Ordering => $this->matchesOrdering($answerPayload, $correctAnswer),
            QuestionType::Matching => $this->matchesMatching($answerPayload, $correctAnswer),
            default => null,
        };

        if ($isCorrect === null) {
            return ['score' => null, 'isCorrect' => null, 'pending' => true];
        }

        return [
            'score' => $isCorrect ? $maxScore : 0.0,
            'isCorrect' => $isCorrect,
            'pending' => false,
        ];
    }

    private function isManualQuestion(QuizAttemptAnswer $answer): bool
    {
        $gradingMethod = (string) data_get($this->arrayAttribute($answer, 'prompt_snapshot_json'), 'grading_method', 'auto');

        return $gradingMethod === 'manual'
            || in_array($answer->question_type, [
                QuestionType::Essay->value,
                QuestionType::AudioResponse->value,
                QuestionType::FileUpload->value,
            ], true);
    }

    /**
     * @param  array<string, mixed>  $answer
     * @param  array<string, mixed>  $correctAnswer
     */
    private function matchesChoice(array $answer, array $correctAnswer): bool
    {
        return is_string($answer['key'] ?? null)
            && is_string($correctAnswer['key'] ?? null)
            && $answer['key'] === $correctAnswer['key'];
    }

    /**
     * @param  array<string, mixed>  $answer
     * @param  array<string, mixed>  $correctAnswer
     */
    private function matchesMultipleChoice(array $answer, array $correctAnswer): bool
    {
        $selectedKeys = $this->stringList($answer['keys'] ?? null);
        $correctKeys = $this->stringList($correctAnswer['keys'] ?? null);

        sort($selectedKeys);
        sort($correctKeys);

        return $selectedKeys !== [] && $selectedKeys === $correctKeys;
    }

    /**
     * @param  array<string, mixed>  $answer
     * @param  array<string, mixed>  $correctAnswer
     */
    private function matchesTrueFalse(array $answer, array $correctAnswer): bool
    {
        return is_bool($answer['value'] ?? null)
            && is_bool($correctAnswer['value'] ?? null)
            && $answer['value'] === $correctAnswer['value'];
    }

    /**
     * @param  array<string, mixed>  $answer
     * @param  array<string, mixed>  $correctAnswer
     */
    private function matchesAcceptedText(QuizAttemptAnswer $attemptAnswer, array $answer, array $correctAnswer): bool
    {
        $values = array_key_exists('values', $answer)
            ? $this->stringList($answer['values'])
            : $this->stringList([$answer['text'] ?? null]);
        $acceptedValues = $this->stringList($correctAnswer['accepted'] ?? null);

        if ($values === [] || $acceptedValues === []) {
            return false;
        }

        $caseSensitive = (bool) data_get($this->arrayAttribute($attemptAnswer, 'prompt_snapshot_json'), 'answer_schema_json.case_sensitive', false);
        $normalizedAccepted = array_map(fn (string $value): string => $this->normalizeTextAnswer($value, $caseSensitive), $acceptedValues);

        foreach ($values as $value) {
            if (! in_array($this->normalizeTextAnswer($value, $caseSensitive), $normalizedAccepted, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $answer
     * @param  array<string, mixed>  $correctAnswer
     */
    private function matchesNumeric(QuizAttemptAnswer $attemptAnswer, array $answer, array $correctAnswer): bool
    {
        $value = $answer['value'] ?? null;
        $correctValue = $correctAnswer['value'] ?? null;

        if (! is_numeric($value) || ! is_numeric($correctValue)) {
            return false;
        }

        $tolerance = $correctAnswer['tolerance'] ?? data_get($this->arrayAttribute($attemptAnswer, 'prompt_snapshot_json'), 'answer_schema_json.tolerance', 0);

        return abs((float) $value - (float) $correctValue) <= (float) $tolerance;
    }

    /**
     * @param  array<string, mixed>  $answer
     * @param  array<string, mixed>  $correctAnswer
     */
    private function matchesOrdering(array $answer, array $correctAnswer): bool
    {
        $answerOrder = $this->stringList($answer['order'] ?? null);
        $correctOrder = $this->stringList($correctAnswer['order'] ?? null);

        return $answerOrder !== [] && $answerOrder === $correctOrder;
    }

    /**
     * @param  array<string, mixed>  $answer
     * @param  array<string, mixed>  $correctAnswer
     */
    private function matchesMatching(array $answer, array $correctAnswer): bool
    {
        $answerPairs = $this->pairList($answer['pairs'] ?? null);
        $correctPairs = $this->pairList($correctAnswer['pairs'] ?? null);

        sort($answerPairs);
        sort($correctPairs);

        return $answerPairs !== [] && $answerPairs === $correctPairs;
    }

    /**
     * @param  array<string, array<string, mixed>>  $itemsById
     */
    private function maxScoreForAnswer(QuizAttemptAnswer $answer, array $itemsById): float
    {
        $item = $itemsById[(string) $answer->item_id] ?? [];
        $points = $item['points'] ?? data_get($this->arrayAttribute($answer, 'prompt_snapshot_json'), 'points', 1);

        return is_numeric($points) ? (float) $points : 1.0;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function selectedItemsById(QuizAttempt $attempt): array
    {
        $snapshot = $this->arrayAttribute($attempt, 'quiz_snapshot_json');
        $items = is_array($snapshot) ? ($snapshot['items'] ?? []) : [];
        $itemsById = [];

        if (! is_array($items)) {
            return [];
        }

        foreach ($items as $item) {
            if (is_array($item) && is_string($item['id'] ?? null)) {
                $itemsById[$item['id']] = $item;
            }
        }

        return $itemsById;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function arrayAttribute(Model $model, string $key): ?array
    {
        $value = $model->getAttribute($key);

        return is_array($value) ? $value : null;
    }

    /**
     * @return list<string>
     */
    private function stringList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $strings = [];

        foreach ($value as $item) {
            if (is_string($item) && $item !== '') {
                $strings[] = $item;
            }
        }

        return $strings;
    }

    /**
     * @return list<string>
     */
    private function pairList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $pairs = [];

        foreach ($value as $pair) {
            if (is_array($pair) && is_string($pair['left'] ?? null) && is_string($pair['right'] ?? null)) {
                $pairs[] = $pair['left'].':'.$pair['right'];
            } elseif (is_array($pair) && is_string($pair[0] ?? null) && is_string($pair[1] ?? null)) {
                $pairs[] = $pair[0].':'.$pair[1];
            }
        }

        return $pairs;
    }

    private function normalizeTextAnswer(string $value, bool $caseSensitive): string
    {
        $value = trim($value);

        return $caseSensitive ? $value : mb_strtolower($value);
    }

    private function roundScore(float $score): float
    {
        return round($score, 2);
    }

    /**
     * @param  array<string, mixed>|null  $settings
     */
    private function passed(?float $score, ?array $settings): ?bool
    {
        $passScore = data_get($settings, 'pass_score');

        if ($score === null || ! is_numeric($passScore)) {
            return null;
        }

        return $score >= (float) $passScore;
    }
}
