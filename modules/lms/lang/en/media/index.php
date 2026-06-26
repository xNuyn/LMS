<?php

return [
    'head' => 'Media Library',
    'badge' => 'Media library',
    'title' => 'Media',
    'description' => 'Upload and manage reusable images, documents, audio, and video for LMS content.',
    'actions' => ['upload' => 'Upload', 'filter' => 'Filter', 'reset' => 'Reset', 'previous' => 'Previous', 'next' => 'Next', 'view' => 'View', 'download' => 'Download'],
    'filters' => ['search' => 'Search title or file name', 'all_types' => 'All media types', 'result_count' => ':from-:to of :total', 'no_results' => 'No media'],
    'form' => ['title' => 'Title', 'file' => 'File', 'asset_type' => 'Asset type', 'error_title' => 'Upload needs review', 'error_description' => 'Check the highlighted fields before uploading.'],
    'empty' => ['title' => 'No media assets found', 'description' => 'Upload a chart, worksheet, audio file, or reference document.'],
    'table' => ['asset' => 'Asset', 'type' => 'Type', 'size' => 'Size', 'attachments' => 'Attachments', 'updated' => 'Updated', 'actions' => 'Actions'],
    'pagination' => ['page' => ':current / :last'],
];
