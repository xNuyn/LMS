<?php

namespace Modules\Core\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Models\User;
use Modules\Core\Services\NotificationCenterService;

class NotificationController extends Controller
{
    public function index(Request $request, NotificationCenterService $notifications): Response
    {
        return Inertia::render('notifications/index', $notifications->page($this->user($request)));
    }

    public function read(Request $request, string $notification, NotificationCenterService $notifications): RedirectResponse
    {
        $notifications->markAsRead($this->user($request), $notification);

        return back();
    }

    public function readAll(Request $request, NotificationCenterService $notifications): RedirectResponse
    {
        $notifications->markAllAsRead($this->user($request));

        return back();
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
