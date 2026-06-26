<?php

return [
    'head' => 'Question Bank',
    'badge' => 'Assessment content',
    'title' => 'Question bank',
    'description' => 'Manage reusable Japanese assessment questions, taxonomy, and version snapshots.',
    'actions' => ['new' => 'New question', 'import' => 'Import CSV', 'taxonomy' => 'Taxonomy', 'filter' => 'Filter', 'reset' => 'Reset', 'previous' => 'Previous', 'next' => 'Next'],
    'filters' => ['search' => 'Search prompt text', 'all_statuses' => 'All statuses', 'all_types' => 'All question types', 'all_subjects' => 'All subjects', 'all_levels' => 'All levels', 'all_topics' => 'All topics', 'all_series' => 'All series', 'result_count' => ':from-:to of :total', 'no_results' => 'No questions'],
    'empty' => ['title' => 'No questions found', 'description' => 'Create reusable questions for quizzes and placement checks.'],
    'table' => ['question' => 'Question', 'status' => 'Status', 'taxonomy' => 'Taxonomy', 'points' => 'Points', 'updated' => 'Updated', 'actions' => 'Actions', 'version' => ':count version', 'versions' => ':count versions', 'view' => 'View', 'edit' => 'Edit'],
    'question_types' => ['single_choice' => 'Single choice', 'multiple_choice' => 'Multiple choice', 'true_false' => 'True/false', 'short_answer' => 'Short answer', 'essay' => 'Essay', 'fill_blank' => 'Fill in the blank', 'matching' => 'Matching', 'ordering' => 'Ordering', 'numeric' => 'Numeric', 'listening' => 'Listening', 'audio_response' => 'Audio response', 'file_upload' => 'File upload'],
    'pagination' => ['page' => ':current / :last', 'rows_per_page' => 'Rows per page'],
];
