<?php

return [
    'head_title' => 'Error :status',
    'eyebrow' => 'Error :status',
    'actions' => [
        'dashboard' => 'Back to dashboard',
        'back' => 'Go back',
    ],
    'sample' => [
        'head_title' => 'Sample Errors',
        'title' => 'Sample Errors',
        'description' => 'Reference entry points for 4xx and 500 error pages rendered through the application exception handler.',
        'open' => 'Open :status',
        'bad_request' => 'Bad request',
        'forbidden' => 'Forbidden',
        'not_found' => 'Not found',
        'server_error' => 'Server error',
    ],
    'statuses' => [
        400 => [
            'title' => 'Bad request',
            'description' => 'The request could not be processed. Check the URL or submitted values and try again.',
        ],
        401 => [
            'title' => 'Authentication required',
            'description' => 'Sign in before opening this screen.',
        ],
        403 => [
            'title' => 'Access denied',
            'description' => 'Your account does not have permission to open this resource.',
        ],
        404 => [
            'title' => 'Page not found',
            'description' => 'The page may have moved, been deleted, or never existed.',
        ],
        419 => [
            'title' => 'Session expired',
            'description' => 'Refresh the page and submit the form again.',
        ],
        429 => [
            'title' => 'Too many requests',
            'description' => 'Wait a moment before trying again.',
        ],
        500 => [
            'title' => 'Server error',
            'description' => 'The application hit an unexpected error while processing the request.',
        ],
        503 => [
            'title' => 'Service unavailable',
            'description' => 'The application is temporarily unavailable. Try again shortly.',
        ],
    ],
];
