<?php

namespace Modules\LMS\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Models\User;
use Modules\Core\Support\Date\DateFormatter;
use Modules\LMS\Services\Classroom\ClassroomInvitationService;

class InvitationController extends Controller
{
    public function show(string $token, Request $request, ClassroomInvitationService $invitations, DateFormatter $dates): Response
    {
        $invitation = $invitations->invitationForToken($token);

        return Inertia::render('lms/invitations/show', [
            'token' => $token,
            'state' => $invitations->tokenState($invitation),
            'canAccept' => $invitations->canAccept($invitation),
            'invitation' => $invitations->invitationContext($invitation, $dates),
            'isAuthenticated' => $request->user() instanceof User,
            'loginUrl' => route('lms.invitations.login', $token),
            'registerUrl' => route('lms.invitations.register', $token),
        ]);
    }

    public function login(string $token, Request $request, ClassroomInvitationService $invitations): RedirectResponse
    {
        return $this->redirectToAuth('login', $token, $request, $invitations);
    }

    public function register(string $token, Request $request, ClassroomInvitationService $invitations): RedirectResponse
    {
        return $this->redirectToAuth('register', $token, $request, $invitations);
    }

    public function claim(string $token, Request $request, ClassroomInvitationService $invitations): RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return redirect()->guest(route('lms.invitations.login', $token));
        }

        return $this->acceptAuthenticated($token, $user, $invitations);
    }

    public function switchAccount(string $token, Request $request, ClassroomInvitationService $invitations): RedirectResponse
    {
        $invitation = $invitations->invitationForToken($token);

        if (! $invitations->canAccept($invitation)) {
            return to_route('lms.invitations.show', $token);
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put('url.intended', route('lms.invitations.claim', $token));

        return to_route('login', [
            'email' => $invitation?->email,
            'invitation' => $token,
        ]);
    }

    public function accept(string $token, Request $request, ClassroomInvitationService $invitations): RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return redirect()->guest(route('lms.invitations.login', $token));
        }

        return $this->acceptAuthenticated($token, $user, $invitations);
    }

    private function redirectToAuth(string $route, string $token, Request $request, ClassroomInvitationService $invitations): RedirectResponse
    {
        $invitation = $invitations->invitationForToken($token);

        if (! $invitations->canAccept($invitation)) {
            return to_route('lms.invitations.show', $token);
        }

        $request->session()->put('url.intended', route('lms.invitations.claim', $token));

        return to_route($route, [
            'email' => $invitation?->email,
            'invitation' => $token,
        ]);
    }

    private function acceptAuthenticated(string $token, User $user, ClassroomInvitationService $invitations): RedirectResponse
    {
        try {
            $invitations->accept($token, $user);
        } catch (ValidationException $exception) {
            return to_route('lms.invitations.show', $token)
                ->withErrors($exception->errors());
        }

        return to_route('lms.student.home');
    }
}
