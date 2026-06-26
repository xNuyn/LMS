<?php

namespace Modules\Core\Support\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class ErrorResponseFactory
{
    /**
     * @return array<string, mixed>
     */
    public function inertiaProps(Request $request, int $status): array
    {
        if ($this->isLmsStatus($request, $status)) {
            $screen = $status === 403 ? '403forbidden' : '404notfound';

            return [
                'status' => $status,
                'error' => [
                    'code' => $this->codeFor($status),
                    'title' => __("lms::err/{$screen}.title"),
                    'description' => __("lms::err/{$screen}.description"),
                    'action' => __("lms::err/{$screen}.actions.home"),
                    'back' => __("lms::err/{$screen}.actions.back"),
                ],
            ];
        }

        return [
            'status' => $status,
            'error' => [
                'code' => $this->codeFor($status),
                'title' => __("core::error.statuses.{$status}.title"),
                'description' => __("core::error.statuses.{$status}.description"),
                'action' => __('core::error.actions.dashboard'),
                'back' => __('core::error.actions.back'),
            ],
        ];
    }

    public function inertiaResponse(Request $request, int $status): Response
    {
        return Inertia::render($this->componentFor($request, $status), $this->inertiaProps($request, $status))
            ->toResponse($request)
            ->setStatusCode($status);
    }

    public function jsonResponse(int $status): JsonResponse
    {
        return response()->json($this->jsonPayload($status), $status);
    }

    /**
     * @return array{message: string, error: array{code: string, status: int, title: string, description: string}}
     */
    public function jsonPayload(int $status): array
    {
        $title = __("core::error.statuses.{$status}.title");
        $description = __("core::error.statuses.{$status}.description");

        return [
            'message' => $title,
            'error' => [
                'code' => $this->codeFor($status),
                'status' => $status,
                'title' => $title,
                'description' => $description,
            ],
        ];
    }

    public function isRenderableStatus(int $status): bool
    {
        return in_array($status, [400, 401, 403, 404, 419, 429, 500, 503], true);
    }

    private function componentFor(Request $request, int $status): string
    {
        if (! $request->is('lms/*')) {
            return 'error';
        }

        return match ($status) {
            403 => 'lms/err/403forbidden',
            404 => 'lms/err/404notfound',
            default => 'error',
        };
    }

    private function isLmsStatus(Request $request, int $status): bool
    {
        return $request->is('lms/*') && in_array($status, [403, 404], true);
    }

    private function codeFor(int $status): string
    {
        return match ($status) {
            400 => 'BAD_REQUEST',
            401 => 'UNAUTHENTICATED',
            403 => 'FORBIDDEN',
            404 => 'NOT_FOUND',
            419 => 'SESSION_EXPIRED',
            429 => 'RATE_LIMITED',
            503 => 'SERVICE_UNAVAILABLE',
            default => 'SERVER_ERROR',
        };
    }
}
