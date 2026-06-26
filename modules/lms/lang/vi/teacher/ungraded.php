<?php

return [
    'head' => 'Hàng đợi chấm bài',
    'badge' => 'Hàng đợi review',
    'title' => 'Hàng đợi chấm bài',
    'description' => 'Xem bài đã nộp, bài nộp lại, các bài cần sửa và bài đã chấm gần đây trong lớp bạn phụ trách.',
    'metrics' => [
        'to_review' => 'Cần chấm',
        'resubmitted' => 'Nộp lại',
        'needs_revision' => 'Cần sửa',
        'graded' => 'Đã chấm',
    ],
    'queue' => [
        'title' => 'Danh sách bài nộp',
    ],
    'filters' => [
        'active' => 'Đang xem lớp: :classroom',
        'all_classes' => 'Tất cả lớp',
        'showing_all' => ':count bài trong tất cả lớp',
        'showing_class' => ':count bài trong lớp đã chọn',
    ],
    'tabs' => [
        'to_review' => 'Cần chấm',
        'resubmitted' => 'Nộp lại',
        'needs_revision' => 'Cần sửa',
        'graded' => 'Đã chấm',
        'all' => 'Tất cả',
    ],
    'empty' => [
        'to_review' => [
            'title' => 'Không có bài chờ chấm',
            'description' => 'Bài đã nộp hoặc nộp lại cần giáo viên xử lý sẽ xuất hiện tại đây.',
        ],
        'resubmitted' => [
            'title' => 'Không có bài nộp lại',
            'description' => 'Bài học viên nộp lại và cần chấm tiếp sẽ được gom tại đây.',
        ],
        'needs_revision' => [
            'title' => 'Không có bài cần sửa',
            'description' => 'Bài đã trả nhưng còn chờ học viên sửa sẽ xuất hiện tại đây.',
        ],
        'graded' => [
            'title' => 'Chưa có bài đã chấm',
            'description' => 'Bài đã chấm hoặc đã trả gần đây sẽ xuất hiện tại đây để đối chiếu.',
        ],
        'all' => [
            'title' => 'Hàng đợi đang trống',
            'description' => 'Không có bài đã nộp, đã trả hoặc đã chấm trong các lớp bạn phụ trách.',
        ],
    ],
    'item_types' => [
        'assignment' => 'Bài tập',
        'quiz' => 'Quiz',
    ],
    'fields' => [
        'classroom' => 'Lớp',
        'context' => 'Khóa / bài học',
        'submitted_at' => 'Đã nộp',
        'due_at' => 'Hạn nộp',
        'attempt' => 'Lần :count',
        'attachments' => ':count file',
    ],
    'values' => [
        'empty' => 'Chưa có dữ liệu',
        'no_course_context' => 'Không có ngữ cảnh khóa học',
        'no_due_date' => 'Không có hạn nộp',
    ],
    'actions' => [
        'review_submission' => 'Chấm bài nộp',
        'continue_grading' => 'Chấm tiếp',
        'view_feedback' => 'Xem feedback',
        'review_quiz' => 'Review quiz',
    ],
];
