<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Models\User;
use Modules\LMS\Http\Requests\Courses\CreateLessonRequest;
use Modules\LMS\Http\Requests\Courses\EditLessonRequest;
use Modules\LMS\Http\Requests\Courses\PreviewLessonRequest;
use Modules\LMS\Http\Requests\Courses\StoreLessonRequest;
use Modules\LMS\Http\Requests\Courses\UpdateLessonRequest;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\Lesson;
use Modules\LMS\Services\Content\CourseAuthoringPageService;
use Modules\LMS\Services\Content\CourseAuthoringService;

class LessonController extends Controller
{
    public function create(
        CreateLessonRequest $request,
        Course $course,
        CourseAuthoringPageService $pages,
    ): Response {
        return Inertia::render('lms/lessons/create', $pages->createLessonPage(
            actor: $this->user($request->user()),
            course: $course,
            preferredModuleId: $request->string('module_id')->toString(),
        ));
    }

    public function store(
        StoreLessonRequest $request,
        Course $course,
        CourseAuthoringService $authoring,
    ): RedirectResponse {
        $lesson = $authoring->createLesson($course, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Lesson {$lesson->title} was created.",
        ]);

        return to_route('lms.courses.lessons.preview', [$course, $lesson]);
    }

    public function edit(
        EditLessonRequest $request,
        Course $course,
        Lesson $lesson,
        CourseAuthoringPageService $pages,
    ): Response {
        return Inertia::render('lms/lessons/edit', $pages->editLessonPage(
            actor: $this->user($request->user()),
            course: $course,
            lesson: $lesson,
        ));
    }

    public function update(
        UpdateLessonRequest $request,
        Course $course,
        Lesson $lesson,
        CourseAuthoringService $authoring,
    ): RedirectResponse {
        $lesson = $authoring->updateLesson($course, $lesson, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Lesson {$lesson->title} was updated.",
        ]);

        return to_route('lms.courses.lessons.preview', [$course, $lesson]);
    }

    public function preview(
        PreviewLessonRequest $request,
        Course $course,
        Lesson $lesson,
        CourseAuthoringPageService $pages,
    ): Response {
        return Inertia::render('lms/lessons/preview', $pages->previewLessonPage(
            actor: $this->user($request->user()),
            course: $course,
            lesson: $lesson,
        ));
    }

    private function user(mixed $user): User
    {
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
