<?php

return [
    'head' => 'Bảng điều khiển LMS',
    'badge' => 'Vận hành',
    'title' => 'Bảng điều khiển LMS',
    'description' => 'Góc vận hành theo phân quyền cho nội dung tiếng Nhật, lớp học, đánh giá và hàng chờ chấm bài.',
    'actions' => [
        'open' => 'Mở',
        'new_course' => 'Tạo khóa học',
        'new_classroom' => 'Tạo lớp học',
        'new_quiz' => 'Tạo quiz',
        'new_flashcard_deck' => 'Tạo bộ flashcard',
    ],
    'metrics' => [
        'content' => [
            'label' => 'Kho nội dung',
            'context' => ':count đã xuất bản',
        ],
        'classrooms' => [
            'label' => 'Lớp học',
            'context' => ':count đang hoạt động',
        ],
        'assignments' => [
            'label' => 'Bài tập',
            'context' => ':count đang mở',
        ],
        'review' => [
            'label' => 'Hàng chờ chấm',
            'context' => ':count quá hạn',
        ],
    ],
    'workspaces' => [
        'content' => [
            'title' => 'Xưởng nội dung',
            'description' => 'Khóa học, quiz và học liệu tái sử dụng cho đội ngũ xây dựng chương trình.',
            'primary' => 'Khóa học',
            'secondary' => 'Quiz',
        ],
        'classrooms' => [
            'title' => 'Vận hành lớp học',
            'description' => 'Thiết lập lớp, học viên, bài tập và trạng thái triển khai trong một khu vực.',
            'primary' => 'Lớp học',
            'secondary' => 'Bài tập mở',
        ],
        'assessment' => [
            'title' => 'Ngân hàng đánh giá',
            'description' => 'Sản xuất quiz, câu hỏi và flashcard cho kiểm tra đầu vào và luyện tập.',
            'primary' => 'Quiz',
            'secondary' => 'Học liệu',
        ],
        'flashcards' => [
            'title' => 'Thư viện bộ flashcard',
            'description' => 'Tạo deck, quản lý thẻ và xuất bản phiên bản để gắn vào bài học.',
            'primary' => 'Deck',
            'secondary' => 'Thẻ',
        ],
        'teaching' => [
            'title' => 'Chấm và phản hồi',
            'description' => 'Bài nộp cần xử lý, bài quá hạn và tín hiệu học tập theo lớp.',
            'primary' => 'Cần chấm',
            'secondary' => 'Quá hạn',
        ],
    ],
    'capabilities' => [
        'title' => 'Quyền đang có',
        'content' => 'Nội dung',
        'create' => 'Tạo mới',
        'classrooms' => 'Lớp học',
        'grading' => 'Chấm bài',
        'reports' => 'Báo cáo',
        'media' => 'Media',
    ],
    'quick_access' => [
        'title' => 'Truy cập nhanh',
        'empty' => 'Vai trò này chưa có thao tác phụ.',
        'media' => 'Thư viện media',
        'question_bank' => 'Ngân hàng câu hỏi',
        'flashcards' => 'Thư viện bộ flashcard',
        'new_question' => 'Tạo câu hỏi',
        'ungraded' => 'Bài chưa chấm',
        'overdue' => 'Bài quá hạn',
        'organization_reports' => 'Báo cáo tổ chức',
    ],
    'locked' => [
        'title' => 'Không thể xem bảng điều khiển',
        'description' => 'Tài khoản của bạn chưa có quyền truy cập bảng điều khiển LMS.',
    ],
    'empty' => [
        'title' => 'Chưa có workspace LMS khả dụng',
        'description' => 'Tài khoản có thể mở dashboard, nhưng chưa được gán quyền cho workspace LMS nào.',
    ],
];
