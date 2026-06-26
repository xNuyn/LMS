<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\MediaAsset;
use Modules\LMS\Models\MediaAttachment;

/** @extends Factory<MediaAttachment> */
class MediaAttachmentFactory extends Factory
{
    protected $model = MediaAttachment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'media_asset_id' => fn (array $attributes) => MediaAsset::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'attachable_type' => Course::class,
            'attachable_id' => fn (array $attributes) => Course::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'purpose' => 'cover',
            'display_order' => 1,
        ];
    }
}
