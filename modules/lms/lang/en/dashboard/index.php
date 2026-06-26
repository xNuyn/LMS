<?php

return [
    'head' => 'LMS Dashboard',
    'badge' => 'Operations',
    'title' => 'LMS Dashboard',
    'description' => 'A permission-aware operating view for Japanese learning content, classrooms, assessments, and review queues.',
    'actions' => [
        'open' => 'Open',
        'new_course' => 'New course',
        'new_classroom' => 'New classroom',
        'new_quiz' => 'New quiz',
        'new_flashcard_deck' => 'New flashcard deck',
    ],
    'metrics' => [
        'content' => [
            'label' => 'Content library',
            'context' => ':count published',
        ],
        'classrooms' => [
            'label' => 'Classrooms',
            'context' => ':count active',
        ],
        'assignments' => [
            'label' => 'Assignments',
            'context' => ':count open',
        ],
        'review' => [
            'label' => 'Review queue',
            'context' => ':count overdue',
        ],
    ],
    'workspaces' => [
        'content' => [
            'title' => 'Content studio',
            'description' => 'Courses, quizzes, and reusable learning assets for curriculum teams.',
            'primary' => 'Courses',
            'secondary' => 'Quizzes',
        ],
        'classrooms' => [
            'title' => 'Classroom operations',
            'description' => 'Class setup, learners, assignments, and delivery state in one place.',
            'primary' => 'Classrooms',
            'secondary' => 'Open assignments',
        ],
        'assessment' => [
            'title' => 'Assessment bank',
            'description' => 'Quiz, question, and flashcard coverage for placement and practice.',
            'primary' => 'Quizzes',
            'secondary' => 'Assets',
        ],
        'flashcards' => [
            'title' => 'Flashcard Deck Library',
            'description' => 'Create decks, manage cards, and publish lesson-ready versions.',
            'primary' => 'Decks',
            'secondary' => 'Cards',
        ],
        'teaching' => [
            'title' => 'Teaching review',
            'description' => 'Submission queues, overdue work, and class-level learning signals.',
            'primary' => 'To review',
            'secondary' => 'Overdue',
        ],
    ],
    'capabilities' => [
        'title' => 'Active permissions',
        'content' => 'Content',
        'create' => 'Create',
        'classrooms' => 'Classrooms',
        'grading' => 'Grading',
        'reports' => 'Reports',
        'media' => 'Media',
    ],
    'quick_access' => [
        'title' => 'Quick access',
        'empty' => 'No secondary actions are available for this role.',
        'media' => 'Media library',
        'question_bank' => 'Question bank',
        'flashcards' => 'Flashcard Deck Library',
        'new_question' => 'New question',
        'ungraded' => 'Ungraded submissions',
        'overdue' => 'Overdue assignments',
        'organization_reports' => 'Organization reports',
    ],
    'locked' => [
        'title' => 'Dashboard unavailable',
        'description' => 'Your account does not have LMS dashboard access.',
    ],
    'empty' => [
        'title' => 'No LMS workspaces available',
        'description' => 'Your account can open the dashboard, but no LMS workspace permissions are currently assigned.',
    ],
];
