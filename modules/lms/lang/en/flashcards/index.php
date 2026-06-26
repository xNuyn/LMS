<?php

return [
    'head' => 'Flashcard Deck Library',
    'badge' => 'Flashcard Decks',
    'title' => 'Flashcard Deck Library',
    'description' => 'Manage reusable flashcard decks, publish versions, and bind them to lessons.',
    'actions' => ['new' => 'New deck', 'filter' => 'Filter', 'reset' => 'Reset', 'previous' => 'Previous', 'next' => 'Next'],
    'filters' => ['search' => 'Search title, description, or language', 'all_statuses' => 'All statuses', 'all_visibility' => 'All visibility', 'all_structure' => 'All structure', 'result_count' => ':from-:to / :total', 'no_results' => 'No flashcards'],
    'empty' => ['title' => 'No flashcard decks', 'description' => 'Create reusable flashcards for multiple courses.'],
    'table' => ['deck' => 'Deck', 'status' => 'Status', 'visibility' => 'Visibility', 'structure' => 'Structure', 'updated' => 'Updated', 'actions' => 'Actions', 'cards' => ':count cards', 'versions' => ':count versions', 'view' => 'View', 'edit' => 'Edit'],
    'visibility_options' => ['private' => 'Private', 'company' => 'Company', 'organization' => 'Organization', 'public' => 'Public'],
    'structure_options' => ['has_cards' => 'Has cards', 'missing_cards' => 'Missing cards', 'has_versions' => 'Has versions', 'missing_versions' => 'Missing versions'],
    'pagination' => ['page' => ':current / :last', 'rows_per_page' => 'Rows per page', 'first' => 'First page', 'last' => 'Last page'],
];
