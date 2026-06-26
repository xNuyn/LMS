<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Models\User;
use Modules\LMS\Http\Requests\Classrooms\CreateClassroomRequest;
use Modules\LMS\Http\Requests\Classrooms\EditClassroomRequest;
use Modules\LMS\Http\Requests\Classrooms\IndexClassroomRequest;
use Modules\LMS\Http\Requests\Classrooms\ShowClassroomRequest;
use Modules\LMS\Http\Requests\Classrooms\StoreClassroomRequest;
use Modules\LMS\Http\Requests\Classrooms\TransitionClassroomRequest;
use Modules\LMS\Http\Requests\Classrooms\UpdateClassroomRequest;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Services\Classroom\ClassroomMutationService;
use Modules\LMS\Services\Classroom\ClassroomPageService;

class ClassroomController extends Controller
{
    public function index(IndexClassroomRequest $request, ClassroomPageService $classrooms): Response
    {
        return Inertia::render('lms/classrooms/index', $classrooms->indexPage(
            actor: $this->user($request->user()),
            filters: $request->filters(),
        ));
    }

    public function create(CreateClassroomRequest $request, ClassroomPageService $classrooms): Response
    {
        return Inertia::render('lms/classrooms/create', $classrooms->createPage());
    }

    public function store(StoreClassroomRequest $request, ClassroomMutationService $classrooms): RedirectResponse
    {
        $classroom = $classrooms->create(
            actor: $this->user($request->user()),
            attributes: $request->validated(),
        );

        return to_route('lms.classrooms.show', $classroom);
    }

    public function show(ShowClassroomRequest $request, Classroom $classroom, ClassroomPageService $classrooms): Response
    {
        return Inertia::render('lms/classrooms/show', $classrooms->showPage(
            classroom: $classroom,
            actor: $this->user($request->user()),
        ));
    }

    public function edit(EditClassroomRequest $request, Classroom $classroom, ClassroomPageService $classrooms): Response
    {
        return Inertia::render('lms/classrooms/edit', $classrooms->editPage($classroom));
    }

    public function update(
        UpdateClassroomRequest $request,
        Classroom $classroom,
        ClassroomMutationService $classrooms,
    ): RedirectResponse {
        $classroom = $classrooms->update(
            classroom: $classroom,
            actor: $this->user($request->user()),
            attributes: $request->validated(),
        );

        return to_route('lms.classrooms.show', $classroom);
    }

    public function activate(
        TransitionClassroomRequest $request,
        Classroom $classroom,
        ClassroomMutationService $classrooms,
    ): RedirectResponse {
        $classroom = $classrooms->activate($classroom, $this->user($request->user()));

        return to_route('lms.classrooms.show', $classroom);
    }

    public function close(
        TransitionClassroomRequest $request,
        Classroom $classroom,
        ClassroomMutationService $classrooms,
    ): RedirectResponse {
        $classroom = $classrooms->close($classroom, $this->user($request->user()));

        return to_route('lms.classrooms.show', $classroom);
    }

    public function archive(
        TransitionClassroomRequest $request,
        Classroom $classroom,
        ClassroomMutationService $classrooms,
    ): RedirectResponse {
        $classroom = $classrooms->archive($classroom, $this->user($request->user()));

        return to_route('lms.classrooms.show', $classroom);
    }

    public function restore(
        TransitionClassroomRequest $request,
        Classroom $classroom,
        ClassroomMutationService $classrooms,
    ): RedirectResponse {
        $classroom = $classrooms->restore($classroom, $this->user($request->user()));

        return to_route('lms.classrooms.show', $classroom);
    }

    private function user(mixed $user): User
    {
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
