<?php

use Inertia\Testing\AssertableInertia as Assert;
use Modules\Core\Enums\SampleItemPriority;
use Modules\Core\Enums\SampleItemStatus;
use Modules\Core\Models\SampleItem;
use Modules\Core\Models\User;

test('sample list uses database records with filters and translations', function () {
    $user = User::factory()->create(['preferred_locale' => 'vi']);
    $item = SampleItem::factory()
        ->forCompany($user->company)
        ->create([
            'sample_code' => 'SMP-1001',
            'title' => 'Repository workflow standard',
            'status' => SampleItemStatus::Active,
            'priority' => SampleItemPriority::High,
        ]);
    SampleItem::factory()->create([
        'sample_code' => 'SMP-OTHER',
        'title' => 'Different company record',
    ]);

    $response = $this
        ->actingAs($user)
        ->withSession(['locale' => 'vi'])
        ->get(route('sample.index', [
            'q' => $item->sample_code,
            'status' => SampleItemStatus::Active->value,
            'priority' => SampleItemPriority::High->value,
            'view' => 'list',
        ]));

    $response
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sample/list')
            ->where('translationNamespace', 'core.sample')
            ->where('translations.core.sample.list.title', 'CRUD mẫu')
            ->where('filters.q', 'SMP-1001')
            ->where('filters.view', 'list')
            ->where('filters.category', 'all')
            ->where('filters.visibility', 'all')
            ->where('filters.sort', 'updated')
            ->where('items.meta.total', 1)
            ->where('items.data.0.sampleCode', 'SMP-1001')
            ->where('items.data.0.title', 'Repository workflow standard'));
});

test('sample workbench uses the same backend and keeps crud in context', function () {
    $user = User::factory()->create(['preferred_locale' => 'en']);
    $item = SampleItem::factory()
        ->forCompany($user->company)
        ->create([
            'sample_code' => 'SMP-3000',
            'title' => 'Workbench selected record',
        ]);

    $this
        ->actingAs($user)
        ->get(route('sample.workbench', ['selected' => $item->sample_code]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sample/workbench')
            ->where('translationNamespace', 'core.sample')
            ->where('selectedItem.sampleCode', 'SMP-3000')
            ->where('items.data.0.sampleCode', 'SMP-3000')
            ->where('defaults.return_to', 'detail'));

    $createResponse = $this
        ->actingAs($user)
        ->post(route('sample.store'), samplePayload([
            'sample_code' => 'SMP-3001',
            'title' => 'Workbench create record',
            'return_to' => 'workbench',
        ]));

    $createResponse->assertRedirect(route('sample.workbench', ['selected' => 'SMP-3001']));

    $created = SampleItem::query()->where('sample_code', 'SMP-3001')->firstOrFail();

    $updateResponse = $this
        ->actingAs($user)
        ->patch(route('sample.update', $created), samplePayload([
            'sample_code' => 'SMP-3002',
            'title' => 'Workbench update record',
            'return_to' => 'workbench',
        ]));

    $updateResponse->assertRedirect(route('sample.workbench', ['selected' => 'SMP-3002']));

    $created->refresh();

    expect($created->sample_code)->toBe('SMP-3002')
        ->and($created->title)->toBe('Workbench update record');

    $this
        ->actingAs($user)
        ->delete(route('sample.destroy', $created), ['return_to' => 'workbench'])
        ->assertRedirect(route('sample.workbench'));
});

test('sample create update detail and delete persist through backend', function () {
    $user = User::factory()->create();

    $createResponse = $this
        ->actingAs($user)
        ->post(route('sample.store'), samplePayload([
            'sample_code' => 'SMP-2001',
            'title' => 'Create screen standard',
            'tag_list' => 'crud, standard',
        ]));

    $createResponse->assertRedirect(route('sample.show', ['sampleItem' => 'SMP-2001']));

    $item = SampleItem::query()->where('sample_code', 'SMP-2001')->firstOrFail();

    expect($item->company_id)->toBe($user->company_id)
        ->and($item->created_by_id)->toBe($user->id)
        ->and($item->tags)->toBe(['crud', 'standard']);

    $this
        ->actingAs($user)
        ->get(route('sample.show', $item))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sample/detail')
            ->where('item.sampleCode', 'SMP-2001')
            ->where('item.title', 'Create screen standard'));

    $updateResponse = $this
        ->actingAs($user)
        ->patch(route('sample.update', $item), samplePayload([
            'sample_code' => 'SMP-2002',
            'title' => 'Update screen standard',
            'status' => SampleItemStatus::Archived->value,
            'priority' => SampleItemPriority::Urgent->value,
            'tag_list' => 'updated, review',
        ]));

    $updateResponse->assertRedirect(route('sample.show', ['sampleItem' => 'SMP-2002']));

    $item->refresh();

    expect($item->sample_code)->toBe('SMP-2002')
        ->and($item->title)->toBe('Update screen standard')
        ->and($item->status)->toBe(SampleItemStatus::Archived)
        ->and($item->priority)->toBe(SampleItemPriority::Urgent)
        ->and($item->tags)->toBe(['updated', 'review']);

    $this
        ->actingAs($user)
        ->delete(route('sample.destroy', $item))
        ->assertRedirect(route('sample.index'));

    expect(SampleItem::query()->whereKey($item)->exists())->toBeFalse()
        ->and(SampleItem::withTrashed()->whereKey($item)->first()?->trashed())->toBeTrue();
});

test('sample error routes render the shared inertia error page', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->get(route('sample.errors'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sample/errors')
            ->where('translationNamespace', 'core.error')
            ->where('translations.core.error.sample.title', 'Sample Errors'));

    $this
        ->actingAs($user)
        ->get(route('sample.error.404'))
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('error')
            ->where('status', 404)
            ->where('error.title', 'Page not found'));

    $this
        ->actingAs($user)
        ->get(route('sample.error.500'))
        ->assertServerError()
        ->assertInertia(fn (Assert $page) => $page
            ->component('error')
            ->where('status', 500)
            ->where('error.title', 'Server error'));
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function samplePayload(array $overrides = []): array
{
    return [
        'sample_code' => 'SMP-0001',
        'title' => 'Sample workflow record',
        'summary' => 'A persisted record used by the sample CRUD screens.',
        'status' => SampleItemStatus::Active->value,
        'priority' => SampleItemPriority::Medium->value,
        'category' => 'operations',
        'owner_name' => 'Sample Owner',
        'due_date' => now()->addWeek()->toDateString(),
        'estimate_hours' => '12.50',
        'is_public' => true,
        'tag_list' => 'sample, workflow',
        'return_to' => 'detail',
        ...$overrides,
    ];
}
