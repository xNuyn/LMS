<?php

namespace Modules\Core\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Http\Requests\Sample\SampleItemUpsertRequest;
use Modules\Core\Models\SampleItem;
use Modules\Core\Models\User;
use Modules\Core\Services\Sample\SampleItemMutationService;
use Modules\Core\Services\Sample\SampleItemPageService;

class SampleItemController extends Controller
{
    public function __construct(
        private readonly SampleItemPageService $pages,
        private readonly SampleItemMutationService $mutations,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('sample/list', $this->pages->listProps(
            filters: $this->pages->filters($request),
            perPage: 10,
        ));
    }

    public function workbench(Request $request): Response
    {
        return Inertia::render('sample/workbench', $this->pages->workbenchProps(
            request: $request,
            filters: $this->pages->filters($request),
            perPage: 12,
        ));
    }

    public function create(): Response
    {
        return Inertia::render('sample/create', $this->pages->createProps());
    }

    public function store(SampleItemUpsertRequest $request): RedirectResponse
    {
        $sampleItem = $this->mutations->create(
            attributes: $request->validated(),
            actor: $request->user() instanceof User ? $request->user() : null,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('core::sample.flash.created')]);

        return $this->redirectAfterMutation($request, $sampleItem);
    }

    public function detail(): Response
    {
        return Inertia::render('sample/detail', $this->pages->latestDetailProps());
    }

    public function show(SampleItem $sampleItem): Response
    {
        return Inertia::render('sample/detail', $this->pages->itemDetailProps($sampleItem));
    }

    public function updateSample(): Response
    {
        return Inertia::render('sample/update', $this->pages->latestDetailProps());
    }

    public function edit(SampleItem $sampleItem): Response
    {
        return Inertia::render('sample/update', $this->pages->itemDetailProps($sampleItem));
    }

    public function update(SampleItemUpsertRequest $request, SampleItem $sampleItem): RedirectResponse
    {
        $sampleItem = $this->mutations->update($sampleItem, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('core::sample.flash.updated')]);

        return $this->redirectAfterMutation($request, $sampleItem);
    }

    public function destroy(Request $request, SampleItem $sampleItem): RedirectResponse
    {
        $this->mutations->delete($sampleItem);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('core::sample.flash.deleted')]);

        if ($request->string('return_to')->toString() === 'workbench') {
            return to_route('sample.workbench');
        }

        return to_route('sample.index');
    }

    public function dialogs(): Response
    {
        return Inertia::render('sample/dialogs', $this->pages->dialogsProps());
    }

    private function redirectAfterMutation(Request $request, SampleItem $sampleItem): RedirectResponse
    {
        if ($request->string('return_to')->toString() === 'workbench') {
            return to_route('sample.workbench', ['selected' => $sampleItem->sample_code]);
        }

        if ($request->string('return_to')->toString() === 'list') {
            return to_route('sample.index');
        }

        return to_route('sample.show', $sampleItem);
    }
}
