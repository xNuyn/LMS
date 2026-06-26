<?php

return [
    'title' => 'Người dùng',
    'list' => [
        'title' => 'Quản lý người dùng',
        'empty_title' => 'Không tìm thấy người dùng',
        'empty_description' => 'Mời người dùng cộng tác trong công ty này.',
    ],
    'actions' => [
        'invite' => 'Mời người dùng',
        'update' => 'Cập nhật người dùng',
        'suspend' => 'Tạm khóa người dùng',
        'activate' => 'Kích hoạt người dùng',
        'assign_roles' => 'Gán vai trò',
    ],
    'fields' => [
        'name' => 'Tên',
        'email' => 'Email',
        'company' => 'Công ty',
        'status' => 'Trạng thái',
        'role' => 'Vai trò',
        'privacy_level' => 'Mức riêng tư',
        'preferred_locale' => 'Ngôn ngữ ưu tiên',
        'preferred_answer_language' => 'Ngôn ngữ trả lời ưu tiên',
        'last_login_at' => 'Lần đăng nhập cuối',
    ],
    'status' => [
        'active' => 'Đang hoạt động',
        'suspended' => 'Bị tạm khóa',
        'invited' => 'Đã mời',
        'deleted' => 'Đã xóa',
    ],
];
