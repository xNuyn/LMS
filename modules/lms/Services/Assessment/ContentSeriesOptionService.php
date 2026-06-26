<?php

namespace Modules\LMS\Services\Assessment;

use Illuminate\Database\Eloquent\Builder;
use Modules\LMS\Models\ContentSeries;

class ContentSeriesOptionService
{
    /**
     * @return list<array{value: string, label: string, description: string|null}>
     */
    public function search(string $query, int $limit): array
    {
        $normalizedQuery = mb_strtolower($query);
        $containsQuery = "%{$normalizedQuery}%";

        return array_values(ContentSeries::query()
            ->forCurrentCompany()
            ->when($query !== '', fn (Builder $builder) => $builder->where(function (Builder $builder) use ($containsQuery): void {
                $builder
                    ->whereRaw('lower(name) like ?', [$containsQuery])
                    ->orWhereRaw('lower(slug) like ?', [$containsQuery])
                    ->orWhereRaw("lower(coalesce(source_key, '')) like ?", [$containsQuery]);
            }))
            ->when($query !== '', fn (Builder $builder) => $builder->orderByRaw(
                "case
                    when lower(name) = ? or lower(slug) = ? or lower(coalesce(source_key, '')) = ? then 0
                    when lower(name) like ? or lower(slug) like ? or lower(coalesce(source_key, '')) like ? then 1
                    else 2
                end",
                [
                    $normalizedQuery,
                    $normalizedQuery,
                    $normalizedQuery,
                    "{$normalizedQuery}%",
                    "{$normalizedQuery}%",
                    "{$normalizedQuery}%",
                ],
            ))
            ->orderBy('name')
            ->limit($limit)
            ->get(['id', 'name', 'series_type', 'skill', 'source'])
            ->map(fn (ContentSeries $series): array => [
                'value' => $series->id,
                'label' => $series->name,
                'description' => $this->description($series),
            ])
            ->all());
    }

    private function description(ContentSeries $series): ?string
    {
        $description = collect([
            $series->series_type,
            $series->skill,
            $series->source,
        ])
            ->filter(fn (mixed $value): bool => is_string($value) && $value !== '')
            ->implode(' / ');

        return $description === '' ? null : $description;
    }
}
