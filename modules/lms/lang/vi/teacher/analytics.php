<?php

return [
    'head' => 'Phân tích lớp :name',
    'eyebrow' => 'Chi tiết lớp giáo viên',
    'actions' => [
        'back' => 'Lớp đang dạy',
        'continue_grading' => 'Chấm tiếp',
        'review_quiz' => 'Chấm quiz',
        'review_submission' => 'Chấm bài',
        'view_feedback' => 'Xem phản hồi',
    ],
    'statuses' => [
        'active' => 'Đang hoạt động',
        'archived' => 'Lưu trữ',
        'closed' => 'Đã đóng',
        'draft' => 'Bản nháp',
    ],
    'periods' => [
        'current' => 'Đang học',
        'ended' => 'Đã kết thúc',
        'undated' => 'Chưa đặt lịch',
        'upcoming' => 'Sắp mở',
    ],
    'positions' => [
        'assistant_teacher' => 'Trợ giảng',
        'supervisor' => 'Giám sát',
        'teacher' => 'Giáo viên',
    ],
    'classroom' => [
        'no_activity' => 'Chưa có hoạt động',
        'no_dates' => 'Chưa đặt thời gian',
    ],
    'signals' => [
        'active_learners' => 'Học viên hoạt động',
        'completion' => 'Tiến độ trung bình',
        'last_activity' => 'Hoạt động cuối',
    ],
    'metrics' => [
        'completion' => 'Tiến độ',
        'learners' => 'Học viên',
        'overdue' => 'Bài quá hạn',
        'ungraded' => 'Cần chấm',
        'helpers' => [
            'active_learners' => ':count học viên có hoạt động',
            'assignments' => ':count bài tập đã phát hành/đóng',
            'missing_work' => ':count lượt chưa nộp',
            'pending_submissions' => ':count bài nộp đang chờ xử lý',
        ],
    ],
    'progress' => [
        'title' => 'Tiến độ học viên',
        'learner' => 'Học viên',
        'lessons' => 'Bài học',
        'completion' => 'Hoàn thành',
        'last_activity' => 'Hoạt động cuối',
        'empty_title' => 'Chưa có tiến độ học viên',
        'empty' => 'Tiến độ sẽ xuất hiện sau khi học viên bắt đầu học trong lớp.',
        'statuses' => [
            'completed' => 'Hoàn thành',
            'in_progress' => 'Đang học',
            'not_started' => 'Chưa bắt đầu',
        ],
    ],
    'submissions' => [
        'title' => 'Báo cáo bài tập',
        'assignment' => 'Bài tập',
        'due_at' => 'Hạn nộp',
        'submitted' => 'Đã nộp',
        'graded' => 'Đã chấm',
        'rate' => 'Tỷ lệ chấm',
        'empty_title' => 'Chưa có bài tập',
        'empty' => 'Bài tập đã phát hành trong lớp sẽ xuất hiện tại đây.',
    ],
    'ungraded' => [
        'title' => 'Hàng đợi cần chấm',
        'empty_title' => 'Không có bài chờ chấm',
        'empty' => 'Bài đã nộp hoặc nộp lại đang chờ chấm sẽ xuất hiện tại đây.',
    ],
    'overdue' => [
        'title' => 'Bài quá hạn',
        'missing' => ':count chưa nộp',
        'empty_title' => 'Không có bài quá hạn',
        'empty' => 'Bài tập đã quá hạn và thiếu bài nộp sẽ xuất hiện tại đây.',
    ],
    'values' => [
        'empty' => '-',
        'untitled' => 'Chưa đặt tên',
    ],
];
