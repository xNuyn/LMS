<?php

namespace Modules\LMS\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Models\User;
use Modules\Core\Services\NotificationCenterService;

class StudentNotificationController extends Controller
{
    public function __invoke(NotificationCenterService $notifications): Response
    {
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        return Inertia::render('lms/student/notifications/index', $notifications->page($user));
    }
}
