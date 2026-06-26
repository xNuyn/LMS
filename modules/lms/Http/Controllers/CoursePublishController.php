<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Modules\Core\Models\User;
use Modules\LMS\Http\Requests\Courses\PublishCourseRequest;
use Modules\LMS\Models\Course;
use Modules\LMS\Services\Content\CoursePublishService;

class CoursePublishController extends Controller
{
    public function store(
        PublishCourseRequest $request,
        Course $course,
        CoursePublishService $publisher,
    ): RedirectResponse {
        $revision = $publisher->publish($course, $this->user($request->user()));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Course revision v{$revision->revision_no} was published.",
        ]);

        return to_route('lms.courses.show', $course);
    }

    private function user(mixed $user): User
    {
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
