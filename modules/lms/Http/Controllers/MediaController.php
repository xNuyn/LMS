<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Models\User;
use Modules\LMS\Http\Requests\Media\DownloadMediaRequest;
use Modules\LMS\Http\Requests\Media\IndexMediaRequest;
use Modules\LMS\Http\Requests\Media\MediaAttachRequest;
use Modules\LMS\Http\Requests\Media\MediaUploadRequest;
use Modules\LMS\Http\Requests\Media\ShowMediaRequest;
use Modules\LMS\Http\Requests\Media\UpdateMediaRequest;
use Modules\LMS\Models\MediaAsset;
use Modules\LMS\Services\Media\MediaLibraryService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController extends Controller
{
    public function index(IndexMediaRequest $request, MediaLibraryService $media): Response
    {
        return Inertia::render('lms/media/index', $media->indexPage(
            actor: $this->user($request->user()),
            filters: $request->filters(),
        ));
    }

    public function store(MediaUploadRequest $request, MediaLibraryService $media): RedirectResponse
    {
        $asset = $media->upload(
            actor: $this->user($request->user()),
            file: $request->file('file'),
            attributes: $request->validated(),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Media {$asset->original_name} was uploaded.",
        ]);

        return to_route('lms.media.index');
    }

    public function show(ShowMediaRequest $request, MediaAsset $asset, MediaLibraryService $media): Response
    {
        return Inertia::render('lms/media/show', $media->showPage(
            actor: $this->user($request->user()),
            asset: $asset,
        ));
    }

    public function update(UpdateMediaRequest $request, MediaAsset $asset, MediaLibraryService $media): RedirectResponse
    {
        $media->update($asset, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Media metadata was updated.',
        ]);

        return to_route('lms.media.show', $asset);
    }

    public function attach(
        MediaAttachRequest $request,
        MediaAsset $asset,
        MediaLibraryService $media,
    ): RedirectResponse {
        $media->attach($asset, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Media attachment was created.',
        ]);

        return to_route('lms.media.show', $asset);
    }

    public function download(
        DownloadMediaRequest $request,
        MediaAsset $asset,
        MediaLibraryService $media,
    ): StreamedResponse {
        $asset = $media->assertReadable($asset);

        return Storage::disk($asset->disk)->download($asset->path, $asset->original_name);
    }

    public function preview(
        DownloadMediaRequest $request,
        MediaAsset $asset,
        MediaLibraryService $media,
    ): StreamedResponse {
        $asset = $media->assertReadable($asset);

        return Storage::disk($asset->disk)->response($asset->path, $asset->original_name, [
            'Content-Type' => $asset->mime_type,
        ]);
    }

    private function user(mixed $user): User
    {
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
