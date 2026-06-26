<?php

return [
    'layout' => ['brand' => 'Japanese Study', 'badge' => 'Học viên', 'nav' => ['home' => 'Trang chủ', 'classes' => 'Lớp học', 'assignments' => 'Bài tập', 'feedback' => 'Phản hồi', 'progress' => 'Tiến độ']],
    'head' => 'Lớp của tôi',
    'title' => 'Lớp của tôi',
    'description' => 'Các lớp bạn đã tham gia ở nhiều tổ chức.',
    'fields' => ['code' => 'Mã', 'not_available' => 'Chưa có dữ liệu', 'position' => 'Vai trò'],
    'actions' => ['open' => 'Mở'],
    'availability' => [
        'status' => ['closed' => 'Đã đóng', 'ended' => 'Đã kết thúc', 'open' => 'Đang mở', 'upcoming' => 'Sắp mở'],
        'open' => 'Đang mở cho học viên',
        'opens_at' => 'Mở từ :date',
        'ended_at' => 'Kết thúc :date',
    ],
    'empty' => ['title' => 'Chưa có lớp học', 'description' => 'Chấp nhận lời mời từ giáo viên để tham gia lớp đầu tiên.'],
];
