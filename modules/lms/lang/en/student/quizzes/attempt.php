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
    'head' => 'Quiz',
    'eyebrow' => 'Quiz',
    'fallback_title' => 'Quiz attempt',
    'fallback_description' => 'Answer each question before submitting.',
    'question' => 'Question :number',
    'untitled_question' => 'Untitled question',
    'points' => ':points pt',
    'actions' => ['save' => 'Save', 'submit' => 'Submit', 'submitting' => 'Submitting...'],
    'errors' => ['save_drafts_failed' => 'Failed to save drafts. Please try again.'],
    'progress' => ['title' => 'Progress', 'description' => ':answered of :total answered'],
    'timing' => ['title' => 'Timing', 'ends_at' => 'Ends at :time', 'no_limit' => 'No time limit', 'time_limit' => 'Limit: :minutes minutes', 'attempt_limit' => 'Attempt: :attempt / :limit', 'attempt_unlimited' => 'Attempt: :attempt / unlimited', 'last_saved' => 'Last saved: :time', 'not_saved' => 'Not saved yet'],
    'countdown' => [
        'submitting' => 'Auto-submitting...',
        'expired' => 'Time expired',
        'stages' => [
            'steady' => 'On track',
            'half' => 'Half time',
            'low' => 'Low time',
            'critical' => 'Final 10%',
            'expired' => 'Expired',
        ],
    ],
    'navigation' => [
        'title' => 'Question Map',
        'description' => 'Click to jump to a question',
        'saved' => 'Saved',
        'unsaved' => 'Unsaved',
        'unanswered' => 'Unanswered',
    ],
];
