<?php

return [
    'head' => 'Quiz LMS',
    'badge' => 'Soạn đánh giá',
    'title' => 'Quiz',
    'description' => 'Tạo, cấu hình, xem trước và xuất bản quiz học tiếng Nhật.',
    'actions' => ['new' => 'Tạo quiz', 'filter' => 'Lọc', 'reset' => 'Đặt lại', 'previous' => 'Trước', 'next' => 'Sau'],
    'filters' => ['search' => 'Tìm tiêu đề, mô tả hoặc series', 'all_statuses' => 'Tất cả trạng thái', 'all_types' => 'Tất cả loại quiz', 'all_visibility' => 'Tất cả phạm vi', 'all_structure' => 'Tất cả cấu trúc', 'all_series' => 'Tất cả series', 'result_count' => ':from-:to / :total', 'no_results' => 'Không có quiz'],
    'empty' => ['title' => 'Không tìm thấy quiz', 'description' => 'Tạo checkpoint, quiz luyện tập hoặc bài kiểm tra cho lớp tiếng Nhật.'],
    'table' => ['quiz' => 'Quiz', 'status' => 'Trạng thái', 'type' => 'Loại', 'visibility' => 'Phạm vi', 'structure' => 'Cấu trúc', 'updated' => 'Cập nhật', 'actions' => 'Thao tác', 'sections' => ':count phần', 'items' => ':count câu hỏi', 'versions' => ':count phiên bản', 'view' => 'Xem', 'edit' => 'Sửa'],
    'quiz_types' => ['checkpoint' => 'Checkpoint', 'exam' => 'Bài thi', 'graded_quiz' => 'Quiz tính điểm', 'homework' => 'Bài tập', 'placement_test' => 'Placement test', 'practice' => 'Luyện tập', 'survey' => 'Khảo sát'],
    'visibility_options' => ['private' => 'Riêng tư', 'company' => 'Công ty', 'organization' => 'Tổ chức', 'public' => 'Công khai'],
    'structure_options' => ['has_items' => 'Có câu hỏi', 'missing_items' => 'Thiếu câu hỏi', 'has_sections' => 'Có phần', 'missing_sections' => 'Thiếu phần', 'has_versions' => 'Có phiên bản', 'missing_versions' => 'Chưa có phiên bản'],
    'pagination' => ['page' => ':current / :last', 'rows_per_page' => 'Số dòng/trang', 'first' => 'Trang đầu', 'last' => 'Trang cuối'],
];
