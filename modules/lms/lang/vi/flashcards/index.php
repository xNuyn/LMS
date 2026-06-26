<?php

return [
    'head' => 'Thư viện bộ flashcard',
    'badge' => 'Bộ flashcard',
    'title' => 'Thư viện bộ flashcard',
    'description' => 'Quản lý các bộ flashcard độc lập, xuất bản phiên bản và gắn vào bài học.',
    'actions' => ['new' => 'Tạo bộ flashcard', 'filter' => 'Lọc', 'reset' => 'Đặt lại', 'previous' => 'Trước', 'next' => 'Sau'],
    'filters' => ['search' => 'Tìm tiêu đề, mô tả hoặc ngôn ngữ', 'all_statuses' => 'Tất cả trạng thái', 'all_visibility' => 'Tất cả phạm vi', 'all_structure' => 'Tất cả cấu trúc', 'result_count' => ':from-:to / :total', 'no_results' => 'Không có flashcard'],
    'empty' => ['title' => 'Chưa có bộ flashcard', 'description' => 'Tạo bộ flashcard để tái sử dụng trong nhiều khóa học.'],
    'table' => ['deck' => 'Bộ flashcard', 'status' => 'Trạng thái', 'visibility' => 'Phạm vi', 'structure' => 'Cấu trúc', 'updated' => 'Cập nhật', 'actions' => 'Thao tác', 'cards' => ':count thẻ', 'versions' => ':count phiên bản', 'view' => 'Xem', 'edit' => 'Sửa'],
    'visibility_options' => ['private' => 'Riêng tư', 'company' => 'Công ty', 'organization' => 'Tổ chức', 'public' => 'Công khai'],
    'structure_options' => ['has_cards' => 'Có thẻ', 'missing_cards' => 'Chưa có thẻ', 'has_versions' => 'Có phiên bản', 'missing_versions' => 'Chưa có phiên bản'],
    'pagination' => ['page' => ':current / :last', 'rows_per_page' => 'Số dòng/trang', 'first' => 'Trang đầu', 'last' => 'Trang cuối'],
];
