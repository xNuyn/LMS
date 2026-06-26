<?php

return [
    'head' => ':name Analytics',
    'eyebrow' => 'Teacher class detail',
    'actions' => [
        'back' => 'Teaching classes',
        'continue_grading' => 'Continue grading',
        'review_quiz' => 'Review quiz',
        'review_submission' => 'Review',
        'view_feedback' => 'View feedback',
    ],
    'statuses' => [
        'active' => 'Active',
        'archived' => 'Archived',
        'closed' => 'Closed',
        'draft' => 'Draft',
    ],
    'periods' => [
        'current' => 'Current',
        'ended' => 'Ended',
        'undated' => 'Unscheduled',
        'upcoming' => 'Upcoming',
    ],
    'positions' => [
        'assistant_teacher' => 'Assistant teacher',
        'supervisor' => 'Supervisor',
        'teacher' => 'Teacher',
    ],
    'classroom' => [
        'no_activity' => 'No activity yet',
        'no_dates' => 'No dates set',
    ],
    'signals' => [
        'active_learners' => 'Active learners',
        'completion' => 'Average completion',
        'last_activity' => 'Last activity',
    ],
    'metrics' => [
        'completion' => 'Completion',
        'learners' => 'Learners',
        'overdue' => 'Overdue',
        'ungraded' => 'To grade',
        'helpers' => [
            'active_learners' => ':count active learners',
            'assignments' => ':count published/closed assignments',
            'missing_work' => ':count missing submissions',
            'pending_submissions' => ':count pending submissions',
        ],
    ],
    'progress' => [
        'title' => 'Learner progress',
        'learner' => 'Learner',
        'lessons' => 'Lessons',
        'completion' => 'Completion',
        'last_activity' => 'Last activity',
        'empty_title' => 'No learner progress',
        'empty' => 'Progress rows appear after learners start course runtime activity in this class.',
        'statuses' => [
            'completed' => 'Completed',
            'in_progress' => 'In progress',
            'not_started' => 'Not started',
        ],
    ],
    'submissions' => [
        'title' => 'Assignment report',
        'assignment' => 'Assignment',
        'due_at' => 'Due',
        'submitted' => 'Submitted',
        'graded' => 'Graded',
        'rate' => 'Grading rate',
        'empty_title' => 'No assignments',
        'empty' => 'Published classroom assignments will appear here.',
    ],
    'ungraded' => [
        'title' => 'Grading queue',
        'empty_title' => 'No ungraded submissions',
        'empty' => 'Submitted or resubmitted learner work waiting for grading will appear here.',
    ],
    'overdue' => [
        'title' => 'Overdue assignments',
        'missing' => ':count missing',
        'empty_title' => 'No overdue assignments',
        'empty' => 'Past-due published assignments with missing submissions will appear here.',
    ],
    'values' => [
        'empty' => '-',
        'untitled' => 'Untitled',
    ],
];
