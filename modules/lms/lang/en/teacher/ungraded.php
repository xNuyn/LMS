<?php

return [
    'head' => 'Teacher Review Queue',
    'badge' => 'Review queue',
    'title' => 'Teacher Review Queue',
    'description' => 'Review submitted work, resubmissions, revision follow-ups, and recently graded items from your classes.',
    'metrics' => [
        'to_review' => 'To review',
        'resubmitted' => 'Resubmitted',
        'needs_revision' => 'Needs revision',
        'graded' => 'Graded',
    ],
    'queue' => [
        'title' => 'Submissions queue',
    ],
    'filters' => [
        'active' => 'Viewing class: :classroom',
        'all_classes' => 'All classes',
        'showing_all' => ':count items across all classes',
        'showing_class' => ':count items in selected class',
    ],
    'tabs' => [
        'to_review' => 'To review',
        'resubmitted' => 'Resubmitted',
        'needs_revision' => 'Needs revision',
        'graded' => 'Graded',
        'all' => 'All',
    ],
    'empty' => [
        'to_review' => [
            'title' => 'Nothing waiting for review',
            'description' => 'Submitted and resubmitted work that still needs teacher action will appear here.',
        ],
        'resubmitted' => [
            'title' => 'No resubmissions',
            'description' => 'Learner resubmissions will be grouped here when they need another review.',
        ],
        'needs_revision' => [
            'title' => 'No revision follow-ups',
            'description' => 'Returned submissions that still need learner revision will appear here.',
        ],
        'graded' => [
            'title' => 'No graded work yet',
            'description' => 'Recently graded or returned submissions will appear here for reference.',
        ],
        'all' => [
            'title' => 'Queue is clear',
            'description' => 'There are no submitted, returned, or graded submissions in your classes.',
        ],
    ],
    'item_types' => [
        'assignment' => 'Assignment',
        'quiz' => 'Quiz',
    ],
    'fields' => [
        'classroom' => 'Class',
        'context' => 'Course / lesson',
        'submitted_at' => 'Submitted',
        'due_at' => 'Due',
        'attempt' => 'Attempt :count',
        'attachments' => ':count files',
    ],
    'values' => [
        'empty' => 'Not available',
        'no_course_context' => 'No course context',
        'no_due_date' => 'No due date',
    ],
    'actions' => [
        'review_submission' => 'Review submission',
        'continue_grading' => 'Continue grading',
        'view_feedback' => 'View feedback',
        'review_quiz' => 'Review quiz',
    ],
];
