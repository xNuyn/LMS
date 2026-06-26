<?php

return [
    'layout' => [
        'brand' => 'Japanese Study',
        'badge' => 'Học viên',
        'nav' => [
            'home' => 'Trang chủ',
            'classes' => 'Lớp học',
            'assignments' => 'Bài tập',
            'feedback' => 'Phản hồi',
            'progress' => 'Tiến độ',
        ],
    ],
    'head' => 'Quiz',
    'eyebrow' => 'Quiz',
    'fallback_title' => 'Lượt làm quiz',
    'fallback_description' => 'Trả lời từng câu hỏi trước khi nộp bài.',
    'question' => 'Câu :number',
    'untitled_question' => 'Câu hỏi chưa có tiêu đề',
    'points' => ':points điểm',
    'actions' => ['save' => 'Lưu', 'submit' => 'Nộp bài', 'submitting' => 'Đang nộp...'],
    'errors' => ['save_drafts_failed' => 'Không thể lưu bản nháp. Vui lòng thử lại.'],
    'progress' => ['title' => 'Tiến độ', 'description' => ':answered / :total đã trả lời'],
    'timing' => ['title' => 'Thời gian', 'ends_at' => 'Kết thúc lúc :time', 'no_limit' => 'Không giới hạn thời gian', 'time_limit' => 'Giới hạn: :minutes phút', 'attempt_limit' => 'Lượt làm: :attempt / :limit', 'attempt_unlimited' => 'Lượt làm: :attempt / không giới hạn', 'last_saved' => 'Lưu lần cuối: :time', 'not_saved' => 'Chưa lưu'],
    'countdown' => [
        'submitting' => 'Đang tự động nộp...',
        'expired' => 'Đã hết giờ',
        'stages' => [
            'steady' => 'Còn nhiều thời gian',
            'half' => 'Còn nửa thời gian',
            'low' => 'Sắp hết giờ',
            'critical' => '10% cuối',
            'expired' => 'Đã hết giờ',
        ],
    ],
    'navigation' => [
        'title' => 'Bản đồ câu hỏi',
        'description' => 'Bấm để chuyển tới câu hỏi',
        'saved' => 'Đã lưu',
        'unsaved' => 'Chưa lưu',
        'unanswered' => 'Chưa trả lời',
    ],
];
