<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Core\Enums\Permission;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\MediaAsset;
use Modules\LMS\Models\MediaAttachment;
use Modules\LMS\Models\QuizAttempt;
use Modules\LMS\Models\Submission;
use Spatie\Permission\Models\Permission as SpatiePermission;

function grantLmsMediaPermissions(User $user, Permission ...$permissions): User
{
    foreach ($permissions as $permission) {
        SpatiePermission::findOrCreate($permission->value);
    }

    $user->givePermissionTo(array_map(
        static fn (Permission $permission): string => $permission->value,
        $permissions,
    ));

    return $user;
}

test('media manager can upload and list media assets', function () {
    Storage::fake('local');

    $company = Company::factory()->create();
    $manager = grantLmsMediaPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsMediaManage,
    );

    $this->actingAs($manager)
        ->post(route('lms.media.store'), [
            'file' => UploadedFile::fake()->create('kana.png', 8, 'image/png'),
            'title' => 'Kana chart',
            'asset_type' => 'image',
            'metadata_json' => ['alt' => 'Kana chart'],
        ])
        ->assertRedirect(route('lms.media.index'));

    $asset = MediaAsset::query()->where('title', 'Kana chart')->firstOrFail();

    Storage::disk('local')->assertExists($asset->path);

    $this->assertDatabaseHas('lms_media_assets', [
        'company_id' => $company->id,
        'original_name' => 'kana.png',
        'asset_type' => 'image',
        'uploaded_by' => $manager->id,
    ]);

    $this->actingAs($manager)
        ->get(route('lms.media.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('lms/media/index', false)
            ->where('assets.meta.total', 1)
            ->where('assets.data.0.id', $asset->id)
        );
});

test('media manager can attach uploaded media to an authoring target', function () {
    $company = Company::factory()->create();
    $manager = grantLmsMediaPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsMediaManage,
    );
    $asset = MediaAsset::factory()->create(['company_id' => $company->id]);
    $course = Course::factory()->forCompany($company)->create();

    $this->actingAs($manager)
        ->post(route('lms.media.attach', $asset), [
            'attachable_type' => Course::class,
            'attachable_id' => $course->id,
            'purpose' => 'cover',
            'display_order' => 1,
            'confirm_attachable_exists' => true,
        ])
        ->assertRedirect(route('lms.media.show', $asset));

    $this->assertDatabaseHas('lms_media_attachments', [
        'company_id' => $company->id,
        'media_asset_id' => $asset->id,
        'attachable_type' => Course::class,
        'attachable_id' => $course->id,
        'purpose' => 'cover',
    ]);
});

test('media manager can inspect usage references and update metadata', function () {
    Storage::fake('local');

    $company = Company::factory()->create();
    $manager = grantLmsMediaPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsMediaManage,
    );
    $asset = MediaAsset::factory()->create([
        'company_id' => $company->id,
        'disk' => 'local',
        'path' => 'lms/media/original.png',
        'title' => 'Original title',
        'asset_type' => 'image',
        'metadata_json' => ['alt' => 'Before'],
    ]);
    Storage::disk('local')->put($asset->path, 'image content');
    $course = Course::factory()->forCompany($company)->create(['title' => 'N5 Course']);

    $this->actingAs($manager)
        ->post(route('lms.media.attach', $asset), [
            'attachable_type' => Course::class,
            'attachable_id' => $course->id,
            'purpose' => 'cover',
            'display_order' => 1,
            'confirm_attachable_exists' => true,
        ])
        ->assertRedirect(route('lms.media.show', $asset));

    $this->actingAs($manager)
        ->get(route('lms.media.show', $asset))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/media/show', false)
            ->where('asset.title', 'Original title')
            ->where('asset.previewAvailable', true)
            ->where('asset.previewUrl', route('lms.media.preview', $asset))
            ->where('attachments.0.attachableLabel', 'N5 Course')
            ->where('attachments.0.purpose', 'cover')
        );

    $this->actingAs($manager)
        ->patch(route('lms.media.update', $asset), [
            'title' => 'Updated title',
            'asset_type' => 'document',
            'metadata_json' => ['alt' => 'After'],
        ])
        ->assertRedirect(route('lms.media.show', $asset));

    $this->assertDatabaseHas('lms_media_assets', [
        'id' => $asset->id,
        'title' => 'Updated title',
        'asset_type' => 'document',
    ]);
});

test('media show resolves legacy LMS morph aliases for usage references', function () {
    $company = Company::factory()->create();
    $manager = grantLmsMediaPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsMediaManage,
    );
    $asset = MediaAsset::factory()->create([
        'company_id' => $company->id,
        'title' => 'Submitted worksheet',
    ]);
    $submission = Submission::factory()->create(['company_id' => $company->id]);

    MediaAttachment::query()->create([
        'company_id' => $company->id,
        'media_asset_id' => $asset->id,
        'attachable_type' => 'lms_submission',
        'attachable_id' => $submission->id,
        'purpose' => 'submission_file',
        'display_order' => 1,
    ]);

    $this->actingAs($manager)
        ->get(route('lms.media.show', $asset))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/media/show', false)
            ->where('attachments.0.attachableType', 'lms_submission')
            ->where('attachments.0.attachableLabel', $submission->id)
            ->where('attachments.0.purpose', 'submission_file')
        );
});

test('media index filters accept snake case query parameters used by the frontend route', function () {
    $company = Company::factory()->create();
    $manager = grantLmsMediaPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsMediaManage,
    );
    $image = MediaAsset::factory()->create([
        'company_id' => $company->id,
        'asset_type' => 'image',
        'title' => 'Kana chart',
    ]);
    MediaAsset::factory()->create([
        'company_id' => $company->id,
        'asset_type' => 'document',
        'title' => 'Lesson notes',
    ]);

    $this->actingAs($manager)
        ->get(route('lms.media.index', ['asset_type' => 'image']))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->where('filters.assetType', 'image')
            ->where('assets.meta.total', 1)
            ->where('assets.data.0.id', $image->id)
        );
});

test('media download is protected by company scoped content access', function () {
    Storage::fake('local');

    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();
    $viewer = grantLmsMediaPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
    );
    $outsider = grantLmsMediaPermissions(
        User::factory()->for($otherCompany)->create(),
        Permission::LmsContentView,
    );
    $asset = MediaAsset::factory()->create([
        'company_id' => $company->id,
        'disk' => 'local',
        'path' => 'lms/media/protected.pdf',
        'original_name' => 'protected.pdf',
    ]);
    Storage::disk('local')->put($asset->path, 'protected content');

    $this->actingAs($viewer)
        ->get(route('lms.media.download', $asset))
        ->assertSuccessful();

    $this->actingAs($outsider)
        ->get(route('lms.media.download', $asset))
        ->assertForbidden();
});

test('media preview streams readable assets inline', function () {
    Storage::fake('local');

    $company = Company::factory()->create();
    $viewer = grantLmsMediaPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
    );
    $asset = MediaAsset::factory()->create([
        'company_id' => $company->id,
        'disk' => 'local',
        'path' => 'lms/media/preview.pdf',
        'original_name' => 'preview.pdf',
        'mime_type' => 'application/pdf',
    ]);
    Storage::disk('local')->put($asset->path, 'preview content');

    $response = $this->actingAs($viewer)
        ->get(route('lms.media.preview', $asset))
        ->assertSuccessful()
        ->assertHeader('content-type', 'application/pdf');

    expect($response->headers->get('content-disposition'))->toStartWith('inline;');
});

test('learner can preview question media from own quiz attempt snapshot', function () {
    Storage::fake('local');

    $company = Company::factory()->create();
    $learner = User::factory()->for($company)->create();
    $otherLearner = User::factory()->for($company)->create();
    $asset = MediaAsset::factory()->create([
        'company_id' => $company->id,
        'disk' => 'local',
        'path' => 'lms/media/question-audio.mp3',
        'original_name' => 'question-audio.mp3',
        'mime_type' => 'audio/mpeg',
        'asset_type' => 'audio',
    ]);
    Storage::disk('local')->put($asset->path, 'audio content');

    QuizAttempt::factory()->create([
        'company_id' => $company->id,
        'learner_id' => $learner->id,
        'quiz_snapshot_json' => [
            'items' => [
                [
                    'id' => (string) str()->uuid(),
                    'question_snapshot' => [
                        'stimulus_json' => [
                            'media' => [
                                [
                                    'type' => 'audio',
                                    'source' => 'media_asset',
                                    'media_asset_id' => $asset->id,
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ]);

    $this->actingAs($learner)
        ->get(route('lms.media.preview', $asset))
        ->assertSuccessful()
        ->assertHeader('content-type', 'audio/mpeg');

    $this->actingAs($otherLearner)
        ->get(route('lms.media.preview', $asset))
        ->assertForbidden();
});
