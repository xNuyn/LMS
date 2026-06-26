<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Models\User;
use Modules\LMS\Http\Requests\ClassroomAssignments\IndexClassroomAssignmentRequest;
use Modules\LMS\Http\Requests\ClassroomAssignments\StoreClassroomAssignmentRequest;
use Modules\LMS\Http\Requests\ClassroomAssignments\TransitionClassroomAssignmentRequest;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Services\Classroom\ClassroomAssignmentPageService;
use Modules\LMS\Services\Classroom\ClassroomAssignmentService;

class ClassroomAssignmentController extends Controller
{
    public function index(IndexClassroomAssignmentRequest $request, Classroom $classroom, ClassroomAssignmentPageService $assignments): Response
    {
        return Inertia::render('lms/classrooms/assignments', $assignments->page($classroom));
    }

    public function store(StoreClassroomAssignmentRequest $request, Classroom $classroom, ClassroomAssignmentService $assignments): RedirectResponse
    {
        $assignments->create($classroom, $this->user($request->user()), $request->validated());

        return to_route('lms.classrooms.assignments.index', $classroom);
    }

    public function publish(TransitionClassroomAssignmentRequest $request, Classroom $classroom, ClassroomAssignment $assignment, ClassroomAssignmentService $assignments): RedirectResponse
    {
        $assignments->publish($assignment, $this->user($request->user()));

        return to_route('lms.classrooms.assignments.index', $classroom);
    }

    public function close(TransitionClassroomAssignmentRequest $request, Classroom $classroom, ClassroomAssignment $assignment, ClassroomAssignmentService $assignments): RedirectResponse
    {
        $assignments->close($assignment, $this->user($request->user()));

        return to_route('lms.classrooms.assignments.index', $classroom);
    }

    public function reopen(TransitionClassroomAssignmentRequest $request, Classroom $classroom, ClassroomAssignment $assignment, ClassroomAssignmentService $assignments): RedirectResponse
    {
        $assignments->reopen($assignment, $this->user($request->user()));

        return to_route('lms.classrooms.assignments.index', $classroom);
    }

    public function archive(TransitionClassroomAssignmentRequest $request, Classroom $classroom, ClassroomAssignment $assignment, ClassroomAssignmentService $assignments): RedirectResponse
    {
        $assignments->archive($assignment, $this->user($request->user()));

        return to_route('lms.classrooms.assignments.index', $classroom);
    }

    private function user(mixed $user): User
    {
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
