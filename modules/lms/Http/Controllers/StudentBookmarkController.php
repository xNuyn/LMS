<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Modules\Core\Models\User;
use Modules\LMS\Http\Requests\Student\StudentBookmarkRequest;
use Modules\LMS\Models\Bookmark;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\Lesson;
use Modules\LMS\Services\Student\StudentLearningService;

class StudentBookmarkController extends Controller
{
    public function store(StudentBookmarkRequest $request, Classroom $classroom, Lesson $lesson, StudentLearningService $learning): RedirectResponse
    {
        $learning->createBookmark($this->user(), $classroom, $lesson, $request->validated());

        return to_route('lms.student.classes.lessons.show', [$classroom, $lesson]);
    }

    public function destroy(Bookmark $bookmark, StudentLearningService $learning): RedirectResponse
    {
        $learning->deleteBookmark($this->user(), $bookmark);

        return back();
    }

    private function user(): User
    {
        $user = request()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
