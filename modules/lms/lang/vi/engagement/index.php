<?php

return [
    'head' => 'Tương tác học tập',
    'title' => 'Tương tác và hỗ trợ học tập',
    'description' => 'Quản lý check-in, nhắc nhở, mẫu phản hồi, tóm tắt tham gia và danh sách cần chú ý.',
    'actions' => ['save' => 'Lưu'],
    'forms' => ['classroom' => 'ID lớp', 'learner' => 'ID học viên', 'title' => 'Tiêu đề', 'questions' => 'Questions JSON', 'message' => 'Nội dung'],
    'checkins' => ['title' => 'Check-in', 'create' => 'Tạo check-in'],
    'reminders' => ['title' => 'Nhắc nhở', 'create' => 'Lên lịch nhắc'],
    'templates' => ['title' => 'Mẫu phản hồi', 'create' => 'Tạo mẫu'],
    'summaries' => ['title' => 'Tóm tắt tham gia', 'activity' => ':lessons bài học, :assignments bài nộp'],
    'alerts' => ['title' => 'Danh sách cần chú ý', 'resolve' => 'Đánh dấu xong'],
];
