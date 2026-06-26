<?php

return [
    'layout' => ['brand' => 'Japanese Study', 'badge' => 'Học viên', 'nav' => ['home' => 'Trang chủ', 'classes' => 'Lớp học', 'assignments' => 'Bài tập', 'feedback' => 'Phản hồi', 'progress' => 'Tiến độ']],
    'detail' => ['eyebrow' => 'Không gian làm bài', 'deadline' => 'Hạn nộp', 'no_deadline' => 'Không có hạn nộp', 'max_score' => 'Điểm tối đa', 'pass_score' => 'Điểm đạt', 'no_description' => 'Bài tập chưa có mô tả.'],
    'submission' => ['title' => 'Bài nộp', 'description' => 'Viết rõ ràng, lưu tiến độ rồi nộp khi đã sẵn sàng.', 'preview_title' => 'Bài đã nộp', 'waiting_review' => 'Đang chờ giáo viên xem xét.', 'no_text_title' => 'Không có nội dung văn bản', 'no_text_description' => 'Bài nộp này chỉ có file đính kèm hoặc dữ liệu lượt làm quiz.', 'placeholder' => 'Viết câu trả lời của bạn.', 'latest' => 'Lần nộp gần nhất', 'closed_badge' => 'Đã đóng', 'closed_title' => 'Không thể nộp bài', 'closed' => 'Bài tập đã đóng hoặc quá hạn.'],
    'quiz' => ['description' => 'Bắt đầu quiz khi bạn sẵn sàng. Lượt làm bài tập sẽ mở trong runtime quiz.', 'question_count' => ':count câu', 'time_limit' => ':minutes phút', 'attempt_limit' => ':count lượt làm'],
    'states' => [
        'processing' => ['title' => 'Đang lưu bài nộp', 'description' => 'Giữ trang này mở trong khi hệ thống xử lý.'],
        'success' => ['title' => 'Đã cập nhật bài nộp', 'description' => 'Trạng thái bài tập mới nhất của bạn đã được lưu.'],
        'failure' => ['title' => 'Kiểm tra bài nộp', 'description' => 'Sửa các lỗi xác thực được đánh dấu rồi thử lại.'],
    ],
    'actions' => ['save_draft' => 'Lưu nháp', 'submit' => 'Nộp bài', 'resubmit' => 'Nộp lại', 'start_quiz' => 'Bắt đầu quiz', 'review_quiz' => 'Xem lại bài làm'],
    'files' => ['title' => 'Tệp đính kèm'],
    'history' => ['title' => 'Lịch sử nộp', 'description' => 'Các lần làm bài sẽ xuất hiện tại đây sau khi lưu hoặc nộp.', 'empty_title' => 'Chưa có lần nộp', 'empty' => 'Chưa có lần nộp nào.', 'attempt' => 'Lần :attempt', 'not_submitted' => 'Chưa nộp'],
];
