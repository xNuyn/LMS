<?php

return [
    'title' => 'Users',
    'list' => [
        'title' => 'User management',
        'empty_title' => 'No users found',
        'empty_description' => 'Invite users to collaborate in this company.',
    ],
    'actions' => [
        'invite' => 'Invite user',
        'update' => 'Update user',
        'suspend' => 'Suspend user',
        'activate' => 'Activate user',
        'assign_roles' => 'Assign roles',
    ],
    'fields' => [
        'name' => 'Name',
        'email' => 'Email',
        'company' => 'Company',
        'status' => 'Status',
        'role' => 'Role',
        'privacy_level' => 'Privacy level',
        'preferred_locale' => 'Preferred locale',
        'preferred_answer_language' => 'Preferred answer language',
        'last_login_at' => 'Last login',
    ],
    'status' => [
        'active' => 'Active',
        'suspended' => 'Suspended',
        'invited' => 'Invited',
        'deleted' => 'Deleted',
    ],
];
