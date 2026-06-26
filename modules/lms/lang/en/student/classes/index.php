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
    'head' => 'My Classes',
    'title' => 'My Classes',
    'description' => 'Classes you have joined across organizations.',
    'fields' => [
        'code' => 'Code',
        'not_available' => 'Not available yet',
        'position' => 'Position',
    ],
    'actions' => [
        'open' => 'Open',
    ],
    'availability' => [
        'status' => ['closed' => 'Closed', 'ended' => 'Ended', 'open' => 'Open now', 'upcoming' => 'Upcoming'],
        'open' => 'Open for learning',
        'opens_at' => 'Opens :date',
        'ended_at' => 'Ended :date',
    ],
    'empty' => [
        'title' => 'No classes yet',
        'description' => 'Accept an invitation from a teacher to join your first class.',
    ],
];
