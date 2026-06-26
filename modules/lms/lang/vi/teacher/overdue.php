<?php

return [
    'head' => 'Bài quá hạn',
    'badge' => 'Theo dõi quá hạn',
    'title' => 'Bài quá hạn',
    'description' => 'Theo dõi các bài tập đã phát hành và đã quá hạn trong các lớp bạn phụ trách, kèm tình trạng nộp bài.',
    'filters' => [
        'active' => 'Đang xem lớp: :classroom',
        'all_classes' => 'Tất cả lớp',
        'showing_all' => ':count bài quá hạn trong tất cả lớp',
        'showing_class' => ':count bài quá hạn trong lớp đã chọn',
    ],
    'metrics' => [
        'assignments' => 'Bài quá hạn',
        'missing' => 'Lượt chưa nộp',
        'oldest_due' => 'Quá hạn lâu nhất',
        'helpers' => [
            'affected' => 'Trên :count lượt học viên được giao',
            'all_classes' => 'Trong :count lớp phụ trách',
            'oldest_due' => 'Theo hạn nộp sớm nhất',
            'selected_class' => 'Trong lớp đang chọn',
        ],
    ],
    'list' => [
        'title' => 'Danh sách quá hạn',
        'missing' => ':count chưa nộp',
        'empty_title' => 'Không có bài quá hạn',
        'empty' => 'Không có bài tập đã phát hành nào quá hạn.',
        'empty_filtered_title' => 'Lớp này không có bài quá hạn',
        'empty_filtered' => 'Chọn lớp khác hoặc quay lại tất cả lớp để xem danh sách đầy đủ.',
    ],
    'fields' => [
        'classroom' => 'Lớp',
        'due_at' => 'Hạn nộp',
        'submissions' => 'Bài nộp',
        'submission_counts' => ':submitted/:total đã nộp',
        'submission_rate' => ':rate% đã nộp',
    ],
    'statuses' => [
        'overdue' => 'Quá hạn',
    ],
    'actions' => [
        'open_class' => 'Mở lớp',
    ],
    'values' => [
        'empty' => '-',
    ],
];
