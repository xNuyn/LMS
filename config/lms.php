<?php

return [
    'invitations' => [
        'default_expiration_days' => (int) env('LMS_INVITATION_DEFAULT_EXPIRATION_DAYS', 5),
    ],

    'assignments' => [
        'max_file_size_kb' => (int) env('LMS_ASSIGNMENT_MAX_FILE_SIZE_KB', 10240),
        'allowed_mimetypes' => env('LMS_ASSIGNMENT_ALLOWED_MIMES', 'application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        'allowed_extensions' => env('LMS_ASSIGNMENT_ALLOWED_EXTENSIONS', 'pdf,docx'),
    ],
];
