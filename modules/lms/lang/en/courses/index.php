<?php

return [
    'head' => 'LMS Courses',
    'badge' => 'Content authoring',
    'title' => 'Courses',
    'description' => 'Manage Japanese learning course drafts, published revisions, modules, and lesson structure.',
    'actions' => [
        'new' => 'New course',
        'filter' => 'Filter',
        'reset' => 'Reset',
        'previous' => 'Previous',
        'next' => 'Next',
    ],
    'stats' => [
        'total' => 'Total',
        'draft' => 'Draft',
        'published' => 'Published',
        'archived' => 'Archived',
    ],
    'filters' => [
        'search' => 'Search title, slug, subtitle',
        'all_statuses' => 'All statuses',
        'all_languages' => 'All languages',
        'all_difficulties' => 'All difficulties',
        'result_count' => ':from-:to of :total',
        'no_results' => 'No courses',
    ],
    'language_options' => [
        'ja' => 'Japanese',
        'en' => 'English',
        'vi' => 'Vietnamese',
    ],
    'empty' => [
        'title' => 'No courses found',
        'description' => 'Create the first Japanese course draft or adjust the filters.',
    ],
    'table' => [
        'course' => 'Course',
        'status' => 'Status',
        'level' => 'Level',
        'structure' => 'Structure',
        'updated' => 'Updated',
        'actions' => 'Actions',
        'lessons' => ':count lessons',
        'modules' => ':count modules',
        'revisions' => ':count revisions',
        'view' => 'View',
        'edit' => 'Edit',
    ],
    'pagination' => [
        'page' => ':current / :last',
        'rows_per_page' => 'Rows per page',
        'first' => 'First page',
        'last' => 'Last page',
    ],
    'breadcrumbs' => [
        'lms' => 'LMS',
        'courses' => 'Courses',
    ],
];
