<?php

return [
    'head' => 'Engagement',
    'title' => 'Engagement and learning support',
    'description' => 'Manage check-ins, reminders, feedback templates, participation summaries, and attention follow-up.',
    'actions' => ['save' => 'Save'],
    'forms' => ['classroom' => 'Classroom ID', 'learner' => 'Learner ID', 'title' => 'Title', 'questions' => 'Questions JSON', 'message' => 'Message'],
    'checkins' => ['title' => 'Check-ins', 'create' => 'Create check-in'],
    'reminders' => ['title' => 'Reminders', 'create' => 'Schedule reminder'],
    'templates' => ['title' => 'Feedback templates', 'create' => 'Create template'],
    'summaries' => ['title' => 'Participation summary', 'activity' => ':lessons lessons, :assignments submissions'],
    'alerts' => ['title' => 'Attention list', 'resolve' => 'Mark done'],
];
