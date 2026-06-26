<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Modules\Core\Models\User;
use Modules\LMS\Http\Requests\ClassroomInvitations\BulkStoreClassroomInvitationRequest;
use Modules\LMS\Http\Requests\ClassroomInvitations\RevokeClassroomInvitationRequest;
use Modules\LMS\Http\Requests\ClassroomInvitations\StoreClassroomInvitationRequest;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomInvitation;
use Modules\LMS\Services\Classroom\ClassroomInvitationService;

class ClassroomInvitationController extends Controller
{
    public function store(
        StoreClassroomInvitationRequest $request,
        Classroom $classroom,
        ClassroomInvitationService $invitations,
    ): RedirectResponse {
        $created = $invitations->create(
            classroom: $classroom,
            actor: $this->user($request->user()),
            email: (string) $request->validated('email'),
            positionCode: (string) $request->validated('position_code'),
            expiresAt: $request->validated('expires_at'),
        );

        return to_route('lms.classrooms.members.index', $classroom)
            ->with('invitation_token', $created['token'])
            ->with('invitation_url', route('lms.invitations.show', $created['token']));
    }

    public function bulk(
        BulkStoreClassroomInvitationRequest $request,
        Classroom $classroom,
        ClassroomInvitationService $invitations,
    ): RedirectResponse {
        $created = $invitations->createMany(
            classroom: $classroom,
            actor: $this->user($request->user()),
            emails: $request->validated('emails'),
            positionCode: (string) $request->validated('position_code'),
            expiresAt: $request->validated('expires_at'),
        );

        return to_route('lms.classrooms.members.index', $classroom)
            ->with('invitation_count', count($created));
    }

    public function revoke(
        RevokeClassroomInvitationRequest $request,
        Classroom $classroom,
        ClassroomInvitation $invitation,
        ClassroomInvitationService $invitations,
    ): RedirectResponse {
        $invitations->revoke($classroom, $invitation, $this->user($request->user()));

        return to_route('lms.classrooms.members.index', $classroom);
    }

    private function user(mixed $user): User
    {
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
