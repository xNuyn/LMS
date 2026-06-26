<?php

return [
    'head' => ':name Assignments',
    'badge' => 'Teacher assignment operations',
    'title' => 'Classroom assignments',
    'description' => 'Create, publish, close, reopen, and archive assignments for this class.',
    'actions' => ['create' => 'Create assignment', 'publish' => 'Publish', 'close' => 'Close', 'reopen' => 'Reopen', 'archive' => 'Archive', 'back' => 'Back to classroom'],
    'forms' => ['create_title' => 'Create assignment', 'title' => 'Title', 'description' => 'Description', 'source_type' => 'Source type', 'quiz_version' => 'Quiz version', 'due_at' => 'Due at', 'max_score' => 'Max score', 'pass_score' => 'Pass score'],
    'table' => ['assignment' => 'Assignment', 'source' => 'Source', 'due' => 'Due', 'score' => 'Score', 'status' => 'Status', 'activity' => 'Activity', 'actions' => 'Actions'],
    'empty' => ['assignments' => 'No assignments yet'],
    'values' => ['empty' => '-'],
];
