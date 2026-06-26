<?php

return [
    'head' => 'Teacher Dashboard',
    'title' => 'Teacher Dashboard',
    'description' => 'Monitor class activity, learner progress, ungraded submissions, and overdue assignments.',
    'empty' => [
        'title' => 'No teaching classes',
        'description' => 'Classes you teach or can report on will appear here.',
    ],
    'metrics' => [
        'classrooms' => 'Classes',
        'learners' => 'Learners',
        'completion' => 'Completion',
        'ungraded' => 'Ungraded',
    ],
    'classes' => [
        'title' => 'Teaching Classes',
        'learners' => 'learners',
        'empty_title' => 'No teaching classes',
        'empty' => 'Assigned classes will appear here after you are added as teacher, assistant, or supervisor.',
    ],
    'progress' => [
        'title' => 'Learner Progress',
        'empty_title' => 'No learner progress',
        'empty' => 'Progress rows appear after learners start course runtime activity.',
    ],
    'submissions' => [
        'title' => 'Submission Report',
        'counts' => ':submitted submitted / :graded graded',
        'empty_title' => 'No submission report',
        'empty' => 'Published classroom assignments will appear here.',
    ],
    'ungraded' => [
        'title' => 'Ungraded Queue',
        'empty_title' => 'No ungraded submissions',
        'empty' => 'Submitted learner work waiting for grading will appear here.',
    ],
    'overdue' => [
        'title' => 'Overdue Assignments',
        'missing' => ':count missing',
        'empty_title' => 'No overdue assignments',
        'empty' => 'Past-due published assignments with missing submissions will appear here.',
    ],
];
