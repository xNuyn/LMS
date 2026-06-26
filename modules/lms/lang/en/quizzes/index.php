<?php

return [
    'head' => 'LMS Quizzes',
    'badge' => 'Assessment authoring',
    'title' => 'Quizzes',
    'description' => 'Create, configure, preview, and publish Japanese learning quizzes.',
    'actions' => ['new' => 'New quiz', 'filter' => 'Filter', 'reset' => 'Reset', 'previous' => 'Previous', 'next' => 'Next'],
    'filters' => ['search' => 'Search title, description, or series', 'all_statuses' => 'All statuses', 'all_types' => 'All quiz types', 'all_visibility' => 'All visibility', 'all_structure' => 'All structure', 'all_series' => 'All series', 'result_count' => ':from-:to of :total', 'no_results' => 'No quizzes'],
    'empty' => ['title' => 'No quizzes found', 'description' => 'Create a checkpoint, practice quiz, or exam for your Japanese class.'],
    'table' => ['quiz' => 'Quiz', 'status' => 'Status', 'type' => 'Type', 'visibility' => 'Visibility', 'structure' => 'Structure', 'updated' => 'Updated', 'actions' => 'Actions', 'sections' => ':count sections', 'items' => ':count items', 'versions' => ':count versions', 'view' => 'View', 'edit' => 'Edit'],
    'quiz_types' => ['checkpoint' => 'Checkpoint', 'exam' => 'Exam', 'graded_quiz' => 'Graded quiz', 'homework' => 'Homework', 'placement_test' => 'Placement test', 'practice' => 'Practice', 'survey' => 'Survey'],
    'visibility_options' => ['private' => 'Private', 'company' => 'Company', 'organization' => 'Organization', 'public' => 'Public'],
    'structure_options' => ['has_items' => 'Has questions', 'missing_items' => 'Missing questions', 'has_sections' => 'Has sections', 'missing_sections' => 'Missing sections', 'has_versions' => 'Has versions', 'missing_versions' => 'No versions'],
    'pagination' => ['page' => ':current / :last', 'rows_per_page' => 'Rows per page', 'first' => 'First page', 'last' => 'Last page'],
];
