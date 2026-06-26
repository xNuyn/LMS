<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\LMS\Models\MediaAsset;
use Modules\LMS\Models\Submission;
use Modules\LMS\Models\SubmissionFile;

/**
 * @extends Factory<SubmissionFile>
 */
class SubmissionFileFactory extends Factory
{
    protected $model = SubmissionFile::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'submission_id' => fn (array $attributes) => Submission::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'media_asset_id' => fn (array $attributes) => MediaAsset::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
        ];
    }
}
