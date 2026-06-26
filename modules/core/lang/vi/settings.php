<?php

return [
    'title' => 'Cài đặt',
    'profile' => [
        'title' => 'Hồ sơ',
        'description' => 'Quản lý thông tin hồ sơ và tùy chọn ngôn ngữ.',
        'fields' => [
            'name' => 'Tên',
            'email' => 'Email',
            'preferred_locale' => 'Ngôn ngữ giao diện',
            'preferred_answer_language' => 'Ngôn ngữ trả lời ưu tiên',
        ],
        'actions' => [
            'save' => 'Lưu hồ sơ',
        ],
        'photo' => [
            'title' => 'Ảnh đại diện',
            'description' => 'Tải lên ảnh mới (JPG, PNG, WEBP, tối đa 2MB)',
            'uploading' => 'Đang tải lên...',
            'upload_btn' => 'Tải ảnh lên',
            'success' => 'Cập nhật ảnh đại diện thành công',
            'error' => 'Cập nhật ảnh đại diện thất bại',
        ],
    ],
    'security' => [
        'title' => 'Bảo mật',
        'description' => 'Quản lý mật khẩu và thiết lập bảo mật tài khoản.',
        'password' => [
            'title' => 'Cập nhật mật khẩu',
            'description' => 'Đảm bảo tài khoản của bạn đang sử dụng mật khẩu dài, ngẫu nhiên để giữ an toàn',
            'current' => 'Mật khẩu hiện tại',
            'new' => 'Mật khẩu mới',
            'confirm' => 'Xác nhận mật khẩu',
            'save' => 'Lưu mật khẩu',
        ],
        'two_factor' => [
            'title' => 'Xác thực hai lớp',
            'description' => 'Quản lý cài đặt xác thực hai lớp của bạn',
            'enabled_msg' => 'Bạn sẽ được yêu cầu nhập mã pin ngẫu nhiên, an toàn trong quá trình đăng nhập. Bạn có thể lấy mã này từ ứng dụng hỗ trợ TOTP trên điện thoại.',
            'disabled_msg' => 'Khi bạn bật xác thực hai lớp, bạn sẽ được yêu cầu nhập mã pin an toàn trong quá trình đăng nhập. Mã pin này có thể được lấy từ ứng dụng hỗ trợ TOTP trên điện thoại.',
            'disable_btn' => 'Tắt 2FA',
            'enable_btn' => 'Bật 2FA',
            'continue_setup' => 'Tiếp tục thiết lập',
        ],
    ],
    'appearance' => [
        'title' => 'Giao diện',
        'description' => 'Chọn giao diện hiển thị.',
        'light' => 'Sáng',
        'dark' => 'Tối',
        'system' => 'Theo hệ thống',
    ],
    'locale' => [
        'title' => 'Ngôn ngữ',
        'description' => 'Chọn ngôn ngữ giao diện và ngôn ngữ trả lời mặc định của AI.',
        'ui_language' => 'Ngôn ngữ giao diện',
        'answer_language' => 'Ngôn ngữ trả lời',
    ],
];
