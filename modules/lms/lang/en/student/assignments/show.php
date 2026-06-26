<?php

return [
    'layout' => [
        'brand' => 'Japanese Study',
        'badge' => 'Student',
        'nav' => [
            'home' => 'Home',
            'classes' => 'Classes',
            'assignments' => 'Tasks',
            'feedback' => 'Feedback',
            'progress' => 'Progress',
        ],
    ],
    'detail' => [
        'eyebrow' => 'Assignment workspace',
        'deadline' => 'Deadline',
        'no_deadline' => 'No deadline',
        'max_score' => 'Max score',
        'pass_score' => 'Pass score',
        'no_description' => 'No assignment description was provided.',
    ],
    'submission' => [
        'title' => 'Submission',
        'description' => 'Write clearly, save progress, then submit when ready.',
        'preview_title' => 'Submitted work',
        'waiting_review' => 'Waiting for teacher review.',
        'no_text_title' => 'No text response',
        'no_text_description' => 'This submission only contains attached files or quiz attempt data.',
        'placeholder' => 'Write your answer.',
        'latest' => 'Latest submission',
        'closed_badge' => 'Closed',
        'closed_title' => 'Submission unavailable',
        'closed' => 'This assignment is closed or past its deadline.',
    ],
    'quiz' => [
        'description' => 'Start the quiz when you are ready. Your assignment attempt opens in the quiz runtime.',
        'question_count' => ':count questions',
        'time_limit' => ':minutes min',
        'attempt_limit' => ':count attempts',
    ],
    'states' => [
        'processing' => [
            'title' => 'Saving submission',
            'description' => 'Keep this page open while the request is processed.',
        ],
        'success' => [
            'title' => 'Submission updated',
            'description' => 'Your latest assignment state has been saved.',
        ],
        'failure' => [
            'title' => 'Check the submission',
            'description' => 'Resolve the highlighted validation errors and try again.',
        ],
    ],
    'actions' => [
        'save_draft' => 'Save draft',
        'submit' => 'Submit',
        'resubmit' => 'Resubmit',
        'start_quiz' => 'Start quiz',
        'review_quiz' => 'Review attempt',
    ],
    'files' => [
        'title' => 'Attachments',
    ],
    'history' => [
        'title' => 'Submission History',
        'description' => 'Your attempts appear here after saving or submitting.',
        'empty_title' => 'No attempts',
        'empty' => 'No submission attempts yet.',
        'attempt' => 'Attempt :attempt',
        'not_submitted' => 'Not submitted',
    ],
];
