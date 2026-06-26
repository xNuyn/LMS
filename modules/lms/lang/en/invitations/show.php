<?php

return [
    'head' => 'Classroom Invitation',
    'brand' => 'Japanese Study',
    'badge' => 'Class invitation',
    'title' => [
        'pending' => 'Join :classroom',
        'accepted' => 'Invitation accepted',
        'expired' => 'Invitation expired',
        'revoked' => 'Invitation revoked',
        'invalid' => 'Invitation unavailable',
    ],
    'description' => [
        'pending' => 'Review the class details and accept the invitation with the email address that received it.',
        'accepted' => 'This invitation has already been accepted.',
        'expired' => 'Ask your teacher or school admin for a new invitation.',
        'revoked' => 'This invitation was revoked by the class administrator.',
        'invalid' => 'The invitation link is invalid or no longer exists.',
    ],
    'labels' => ['classroom' => 'Classroom', 'code' => 'Code', 'email' => 'Invited email', 'position' => 'Position', 'expires' => 'Expires'],
    'actions' => ['accept' => 'Accept invitation', 'register' => 'Create account & join class', 'sign_in' => 'I already have an account', 'switch_account' => 'Sign in with invited email', 'student_home' => 'Go to student home'],
    'account_mismatch' => [
        'title' => 'You are signed in with a different email',
        'description' => 'The current account is :current, but this invitation was sent to :invited. Switch accounts to accept the invitation.',
    ],
    'classroom_unavailable' => [
        'title' => 'Classroom is not open to learners',
        'description' => 'This invitation can only be accepted after the classroom is activated. Contact your teacher or class administrator.',
    ],
    'errors' => ['title' => 'Invitation could not be accepted'],
    'values' => ['empty' => '-'],
];
