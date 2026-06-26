<?php

return [
    'head' => 'Question taxonomy',
    'title' => 'Question taxonomy',
    'description' => 'Manage subjects, levels, and topics used by question filters and import workflows.',
    'actions' => ['back' => 'Back to question bank', 'create' => 'Create'],
    'types' => ['subject' => 'Subject', 'level' => 'Level', 'topic' => 'Topic'],
    'filters' => ['search' => 'Search taxonomy by name, code, or subject'],
    'form' => ['type' => 'Type', 'name' => 'Name', 'code' => 'Code', 'subject' => 'Subject', 'order' => 'Order'],
    'table' => ['name' => 'Name', 'code' => 'Code', 'questions' => 'Questions', 'no_results' => 'No matching taxonomy'],
];
