<?php

return [
    'head' => 'Classrooms',
    'badge' => 'Classroom management',
    'title' => 'Classrooms',
    'description' => 'Manage Japanese class cohorts, lifecycle, members, curriculum, and assignments.',
    'actions' => ['new' => 'New classroom', 'filter' => 'Filter', 'reset' => 'Reset', 'previous' => 'Previous', 'next' => 'Next'],
    'stats' => ['total' => 'Total', 'draft' => 'Draft', 'active' => 'Active', 'closed' => 'Closed'],
    'filters' => ['search' => 'Search name or code', 'all_statuses' => 'All statuses', 'result_count' => ':from-:to of :total', 'no_results' => 'No classrooms'],
    'empty' => ['title' => 'No classrooms found', 'description' => 'Create a classroom before adding learners, curriculum, or assignments.'],
    'table' => ['classroom' => 'Classroom', 'status' => 'Status', 'schedule' => 'Schedule', 'members' => 'Members', 'curriculum' => 'Curriculum', 'assignments' => 'Assignments', 'updated' => 'Updated', 'actions' => 'Actions', 'view' => 'View', 'edit' => 'Edit'],
    'pagination' => ['page' => ':current / :last'],
];
