<?php

return [
    'head' => 'Overdue Assignments',
    'badge' => 'Overdue tracking',
    'title' => 'Overdue Assignments',
    'description' => 'Track published assignments that are past due in the classes you manage, including submission status.',
    'filters' => [
        'active' => 'Viewing class: :classroom',
        'all_classes' => 'All classes',
        'showing_all' => ':count overdue assignments across all classes',
        'showing_class' => ':count overdue assignments in selected class',
    ],
    'metrics' => [
        'assignments' => 'Overdue assignments',
        'missing' => 'Missing submissions',
        'oldest_due' => 'Oldest due date',
        'helpers' => [
            'affected' => 'Across :count assigned learner slots',
            'all_classes' => 'Across :count managed classes',
            'oldest_due' => 'Based on earliest due date',
            'selected_class' => 'In the selected class',
        ],
    ],
    'list' => [
        'title' => 'Overdue list',
        'missing' => ':count missing',
        'empty_title' => 'No overdue assignments',
        'empty' => 'No published assignments are past due.',
        'empty_filtered_title' => 'No overdue assignments in this class',
        'empty_filtered' => 'Choose another class or return to all classes to review the full list.',
    ],
    'fields' => [
        'classroom' => 'Class',
        'due_at' => 'Due',
        'submissions' => 'Submissions',
        'submission_counts' => ':submitted/:total submitted',
        'submission_rate' => ':rate% submitted',
    ],
    'statuses' => [
        'overdue' => 'Overdue',
    ],
    'actions' => [
        'open_class' => 'Open class',
    ],
    'values' => [
        'empty' => '-',
    ],
];
