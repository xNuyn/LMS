<?php

return [
    'title' => 'Settings',
    'profile' => [
        'title' => 'Profile',
        'description' => 'Manage your profile details and language preferences.',
        'fields' => [
            'name' => 'Name',
            'email' => 'Email',
            'preferred_locale' => 'Preferred locale',
            'preferred_answer_language' => 'Preferred answer language',
        ],
        'actions' => [
            'save' => 'Save profile',
        ],
        'photo' => [
            'title' => 'Profile Photo',
            'description' => 'Upload a new avatar (JPG, PNG, WEBP, max 2MB)',
            'uploading' => 'Uploading...',
            'upload_btn' => 'Upload Avatar',
            'success' => 'Avatar updated successfully',
            'error' => 'Failed to update avatar',
        ],
    ],
    'security' => [
        'title' => 'Security',
        'description' => 'Manage password and account security settings.',
        'password' => [
            'title' => 'Update password',
            'description' => 'Ensure your account is using a long, random password to stay secure',
            'current' => 'Current password',
            'new' => 'New password',
            'confirm' => 'Confirm password',
            'save' => 'Save password',
        ],
        'two_factor' => [
            'title' => 'Two-factor authentication',
            'description' => 'Manage your two-factor authentication settings',
            'enabled_msg' => 'You will be prompted for a secure, random pin during login, which you can retrieve from the TOTP-supported application on your phone.',
            'disabled_msg' => 'When you enable two-factor authentication, you will be prompted for a secure pin during login. This pin can be retrieved from a TOTP-supported application on your phone.',
            'disable_btn' => 'Disable 2FA',
            'enable_btn' => 'Enable 2FA',
            'continue_setup' => 'Continue setup',
        ],
    ],
    'appearance' => [
        'title' => 'Appearance',
        'description' => 'Choose the interface theme.',
        'light' => 'Light',
        'dark' => 'Dark',
        'system' => 'System',
    ],
    'locale' => [
        'title' => 'Language',
        'description' => 'Choose UI language and default AI answer language.',
        'ui_language' => 'UI language',
        'answer_language' => 'Answer language',
    ],
];
