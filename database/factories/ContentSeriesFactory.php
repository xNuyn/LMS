<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Core\Models\Company;
use Modules\LMS\Models\ContentSeries;

/**
 * @extends Factory<ContentSeries>
 */
class ContentSeriesFactory extends Factory
{
    protected $model = ContentSeries::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $words = fake()->unique()->words(3);
        $name = 'Japanese '.implode(' ', is_array($words) ? $words : [$words]);

        return [
            'company_id' => Company::factory(),
            'subject_id' => null,
            'level_id' => null,
            'name' => $name,
            'slug' => Str::slug($name),
            'series_type' => 'legacy_series',
            'skill' => null,
            'source' => 'manual',
            'source_key' => null,
            'description' => fake()->optional()->sentence(),
            'metadata_json' => [],
        ];
    }
}
