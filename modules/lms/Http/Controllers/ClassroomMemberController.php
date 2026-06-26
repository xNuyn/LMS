<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Models\User;
use Modules\LMS\Http\Requests\ClassroomMembers\IndexClassroomMemberRequest;
use Modules\LMS\Http\Requests\ClassroomMembers\StoreClassroomMemberRequest;
use Modules\LMS\Http\Requests\ClassroomMembers\TransitionClassroomMemberRequest;
use Modules\LMS\Http\Requests\ClassroomMembers\UpdateClassroomMemberRequest;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomMember;
use Modules\LMS\Services\Classroom\ClassroomMemberMutationService;
use Modules\LMS\Services\Classroom\ClassroomMemberPageService;

class ClassroomMemberController extends Controller
{
    public function index(
        IndexClassroomMemberRequest $request,
        Classroom $classroom,
        ClassroomMemberPageService $members,
    ): Response {
        return Inertia::render('lms/classrooms/members', $members->page(
            classroom: $classroom,
            actor: $this->user($request->user()),
        ));
    }

    public function store(
        StoreClassroomMemberRequest $request,
        Classroom $classroom,
        ClassroomMemberMutationService $members,
    ): RedirectResponse {
        $members->addExistingUser(
            classroom: $classroom,
            actor: $this->user($request->user()),
            userId: (string) $request->validated('user_id'),
            positionCode: (string) $request->validated('position_code'),
        );

        return to_route('lms.classrooms.members.index', $classroom);
    }

    public function update(
        UpdateClassroomMemberRequest $request,
        Classroom $classroom,
        ClassroomMember $member,
        ClassroomMemberMutationService $members,
    ): RedirectResponse {
        $members->updatePosition(
            classroom: $classroom,
            member: $member,
            positionCode: (string) $request->validated('position_code'),
        );

        return to_route('lms.classrooms.members.index', $classroom);
    }

    public function suspend(
        TransitionClassroomMemberRequest $request,
        Classroom $classroom,
        ClassroomMember $member,
        ClassroomMemberMutationService $members,
    ): RedirectResponse {
        $members->suspend($classroom, $member);

        return to_route('lms.classrooms.members.index', $classroom);
    }

    public function reactivate(
        TransitionClassroomMemberRequest $request,
        Classroom $classroom,
        ClassroomMember $member,
        ClassroomMemberMutationService $members,
    ): RedirectResponse {
        $members->reactivate($classroom, $member);

        return to_route('lms.classrooms.members.index', $classroom);
    }

    public function remove(
        TransitionClassroomMemberRequest $request,
        Classroom $classroom,
        ClassroomMember $member,
        ClassroomMemberMutationService $members,
    ): RedirectResponse {
        $members->remove($classroom, $member);

        return to_route('lms.classrooms.members.index', $classroom);
    }

    private function user(mixed $user): User
    {
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
