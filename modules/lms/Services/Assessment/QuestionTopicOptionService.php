<?php

namespace Modules\LMS\Services\Assessment;

use Illuminate\Database\Eloquent\Builder;
use Modules\LMS\Models\QuestionTopic;

class QuestionTopicOptionService
{
    /**
     * @return list<array{value: string, label: string, description: string|null}>
     */
    public function search(string $query, int $limit): array
    {
        $normalizedQuery = mb_strtolower($query);
        $containsQuery = "%{$normalizedQuery}%";

        return array_values(QuestionTopic::query()
            ->forCurrentCompany()
            ->with('subject:id,name')
            ->when($query !== '', fn (Builder $builder) => $builder->where(function (Builder $builder) use ($containsQuery): void {
                $builder
                    ->whereRaw('lower(name) like ?', [$containsQuery])
                    ->orWhereRaw('lower(code) like ?', [$containsQuery])
                    ->orWhereRaw("lower(coalesce(description, '')) like ?", [$containsQuery]);
            }))
            ->when($query !== '', fn (Builder $builder) => $builder->orderByRaw(
                'case
                    when lower(name) = ? or lower(code) = ? then 0
                    when lower(name) like ? or lower(code) like ? then 1
                    else 2
                end',
                [
                    $normalizedQuery,
                    $normalizedQuery,
                    "{$normalizedQuery}%",
                    "{$normalizedQuery}%",
                ],
            ))
            ->orderBy('display_order')
            ->orderBy('name')
            ->limit($limit)
            ->get(['id', 'subject_id', 'name', 'code'])
            ->map(fn (QuestionTopic $topic): array => [
                'value' => $topic->id,
                'label' => $topic->name,
                'description' => $topic->subject?->name,
            ])
            ->all());
    }
}
