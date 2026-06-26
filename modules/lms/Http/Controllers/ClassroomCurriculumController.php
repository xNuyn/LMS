<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Models\User;
use Modules\LMS\Http\Requests\ClassroomCurriculum\IndexClassroomCurriculumRequest;
use Modules\LMS\Http\Requests\ClassroomCurriculum\RemoveClassroomCurriculumRequest;
use Modules\LMS\Http\Requests\ClassroomCurriculum\ReorderClassroomCurriculumRequest;
use Modules\LMS\Http\Requests\ClassroomCurriculum\StoreClassroomCurriculumRequest;
use Modules\LMS\Http\Requests\ClassroomCurriculum\UpdateClassroomCurriculumRequest;
use Modules\LMS\Http\Requests\ClassroomCurriculum\UpgradeClassroomCurriculumRequest;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomCourse;
use Modules\LMS\Services\Classroom\ClassroomCurriculumService;

class ClassroomCurriculumController extends Controller
{
    public function index(IndexClassroomCurriculumRequest $request, Classroom $classroom, ClassroomCurriculumService $curriculum): Response
    {
        return Inertia::render('lms/classrooms/curriculum', $curriculum->page($classroom));
    }

    public function store(StoreClassroomCurriculumRequest $request, Classroom $classroom, ClassroomCurriculumService $curriculum): RedirectResponse
    {
        $curriculum->attach(
            classroom: $classroom,
            actor: $this->user($request->user()),
            courseRevisionId: (string) $request->validated('course_revision_id'),
            startsAt: $request->validated('starts_at'),
            endsAt: $request->validated('ends_at'),
        );

        return to_route('lms.classrooms.curriculum.index', $classroom);
    }

    public function reorder(ReorderClassroomCurriculumRequest $request, Classroom $classroom, ClassroomCurriculumService $curriculum): RedirectResponse
    {
        $curriculum->reorder($classroom, $request->validated('items'));

        return to_route('lms.classrooms.curriculum.index', $classroom);
    }

    public function update(UpdateClassroomCurriculumRequest $request, Classroom $classroom, ClassroomCourse $curriculum, ClassroomCurriculumService $service): RedirectResponse
    {
        $service->update($classroom, $curriculum, $request->validated());

        return to_route('lms.classrooms.curriculum.index', $classroom);
    }

    public function upgrade(UpgradeClassroomCurriculumRequest $request, Classroom $classroom, ClassroomCourse $curriculum, ClassroomCurriculumService $service): RedirectResponse
    {
        $service->upgrade(
            classroom: $classroom,
            curriculum: $curriculum,
            courseRevisionId: (string) $request->validated('course_revision_id'),
        );

        return to_route('lms.classrooms.curriculum.index', $classroom);
    }

    public function remove(RemoveClassroomCurriculumRequest $request, Classroom $classroom, ClassroomCourse $curriculum, ClassroomCurriculumService $service): RedirectResponse
    {
        $service->remove($classroom, $curriculum);

        return to_route('lms.classrooms.curriculum.index', $classroom);
    }

    private function user(mixed $user): User
    {
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
