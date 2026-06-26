<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Models\User;
use Modules\LMS\Http\Requests\Courses\ArchiveCourseRequest;
use Modules\LMS\Http\Requests\Courses\CreateCourseRequest;
use Modules\LMS\Http\Requests\Courses\EditCourseRequest;
use Modules\LMS\Http\Requests\Courses\IndexCourseRequest;
use Modules\LMS\Http\Requests\Courses\RestoreCourseRequest;
use Modules\LMS\Http\Requests\Courses\ShowCourseRequest;
use Modules\LMS\Http\Requests\Courses\StoreCourseRequest;
use Modules\LMS\Http\Requests\Courses\UpdateCourseRequest;
use Modules\LMS\Models\Course;
use Modules\LMS\Services\Content\CourseMutationService;
use Modules\LMS\Services\Content\CoursePageService;

class CourseController extends Controller
{
    public function index(IndexCourseRequest $request, CoursePageService $courses): Response
    {
        return Inertia::render('lms/courses/index', $courses->indexPage(
            actor: $this->user($request->user()),
            filters: $request->filters(),
        ));
    }

    public function create(CreateCourseRequest $request, CoursePageService $courses): Response
    {
        return Inertia::render('lms/courses/create', $courses->createPage(
            actor: $this->user($request->user()),
        ));
    }

    public function store(StoreCourseRequest $request, CourseMutationService $courses): RedirectResponse
    {
        $course = $courses->create(
            actor: $this->user($request->user()),
            attributes: $request->validated(),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Course {$course->title} was created.",
        ]);

        return to_route('lms.courses.show', $course);
    }

    public function show(ShowCourseRequest $request, Course $course, CoursePageService $courses): Response
    {
        return Inertia::render('lms/courses/show', $courses->showPage(
            actor: $this->user($request->user()),
            course: $course,
        ));
    }

    public function edit(EditCourseRequest $request, Course $course, CoursePageService $courses): Response
    {
        return Inertia::render('lms/courses/edit', $courses->editPage(
            actor: $this->user($request->user()),
            course: $course,
        ));
    }

    public function update(
        UpdateCourseRequest $request,
        Course $course,
        CourseMutationService $courses,
    ): RedirectResponse {
        $course = $courses->update(
            course: $course,
            actor: $this->user($request->user()),
            attributes: $request->validated(),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Course {$course->title} was updated.",
        ]);

        return to_route('lms.courses.show', $course);
    }

    public function archive(
        ArchiveCourseRequest $request,
        Course $course,
        CourseMutationService $courses,
    ): RedirectResponse {
        $course = $courses->archive(
            course: $course,
            actor: $this->user($request->user()),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Course {$course->title} was archived.",
        ]);

        return to_route('lms.courses.index');
    }

    public function restore(
        RestoreCourseRequest $request,
        Course $course,
        CourseMutationService $courses,
    ): RedirectResponse {
        $course = $courses->restore(
            course: $course,
            actor: $this->user($request->user()),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Course {$course->title} was restored to draft.",
        ]);

        return to_route('lms.courses.show', $course);
    }

    private function user(mixed $user): User
    {
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
