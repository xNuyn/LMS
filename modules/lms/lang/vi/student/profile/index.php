<?php

return [
    'head_title' => 'Cài đặt tài khoản',
    'title' => 'Cài đặt tài khoản',
    'description' => 'Quản lý thông tin hồ sơ và ảnh đại diện của bạn',

    'photo' => [
        'title' => 'Ảnh đại diện',
        'description' => 'Tải lên ảnh mới (JPG, PNG, WEBP, tối đa 2MB)',
        'uploading' => 'Đang tải lên...',
        'upload_btn' => 'Tải ảnh lên',
        'success' => 'Cập nhật ảnh đại diện thành công',
    ],

    'info' => [
        'name' => 'Họ và tên',
        'email' => 'Địa chỉ email',
    ],

    'password' => [
        'title' => 'Cập nhật mật khẩu',
        'description' => 'Đảm bảo tài khoản của bạn đang sử dụng một mật khẩu dài, ngẫu nhiên để luôn an toàn',
        'current' => 'Mật khẩu hiện tại',
        'new' => 'Mật khẩu mới',
        'confirm' => 'Xác nhận mật khẩu',
        'save' => 'Lưu mật khẩu',
    ],

    'two_factor' => [
        'title' => 'Xác thực hai bước (2FA)',
        'description' => 'Quản lý cài đặt xác thực hai bước của bạn',
        'enabled_msg' => 'Bạn sẽ được yêu cầu nhập mã pin ngẫu nhiên, an toàn trong quá trình đăng nhập, bạn có thể lấy mã này từ ứng dụng hỗ trợ TOTP trên điện thoại của mình.',
        'disabled_msg' => 'Khi bạn bật xác thực hai bước, bạn sẽ được yêu cầu nhập mã pin an toàn trong quá trình đăng nhập. Mã pin này có thể được lấy từ ứng dụng hỗ trợ TOTP trên điện thoại của bạn.',
        'disable_btn' => 'Tắt 2FA',
        'enable_btn' => 'Bật 2FA',
        'continue_setup' => 'Tiếp tục cài đặt',
    ],
];
