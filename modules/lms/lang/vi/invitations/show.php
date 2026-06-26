<?php

return [
    'head' => 'Lời mời vào lớp',
    'brand' => 'Japanese Study',
    'badge' => 'Lời mời lớp học',
    'title' => [
        'pending' => 'Tham gia :classroom',
        'accepted' => 'Lời mời đã được chấp nhận',
        'expired' => 'Lời mời đã hết hạn',
        'revoked' => 'Lời mời đã bị thu hồi',
        'invalid' => 'Lời mời không khả dụng',
    ],
    'description' => [
        'pending' => 'Kiểm tra thông tin lớp và chấp nhận lời mời bằng email đã nhận lời mời.',
        'accepted' => 'Lời mời này đã được chấp nhận.',
        'expired' => 'Hãy yêu cầu giáo viên hoặc quản trị trường gửi lời mời mới.',
        'revoked' => 'Lời mời này đã bị quản trị lớp thu hồi.',
        'invalid' => 'Liên kết lời mời không hợp lệ hoặc không còn tồn tại.',
    ],
    'labels' => ['classroom' => 'Lớp học', 'code' => 'Mã lớp', 'email' => 'Email được mời', 'position' => 'Vai trò', 'expires' => 'Hết hạn'],
    'actions' => ['accept' => 'Chấp nhận lời mời', 'register' => 'Tạo tài khoản & tham gia lớp', 'sign_in' => 'Tôi đã có tài khoản', 'switch_account' => 'Đăng nhập bằng email được mời', 'student_home' => 'Vào trang học viên'],
    'account_mismatch' => [
        'title' => 'Bạn đang đăng nhập bằng email khác',
        'description' => 'Tài khoản hiện tại là :current, nhưng lời mời được gửi tới :invited. Hãy chuyển tài khoản để chấp nhận lời mời.',
    ],
    'classroom_unavailable' => [
        'title' => 'Lớp học chưa mở cho học viên',
        'description' => 'Lời mời chỉ có thể được chấp nhận sau khi lớp được kích hoạt. Hãy liên hệ giáo viên hoặc quản trị lớp.',
    ],
    'errors' => ['title' => 'Không thể chấp nhận lời mời'],
    'values' => ['empty' => '-'],
];
