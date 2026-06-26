<?php

return [
    'head' => 'Khóa học LMS',
    'badge' => 'Soạn nội dung',
    'title' => 'Khóa học',
    'description' => 'Quản lý bản nháp khóa học tiếng Nhật, phiên bản đã xuất bản, học phần và cấu trúc bài học.',
    'actions' => [
        'new' => 'Tạo khóa học',
        'filter' => 'Lọc',
        'reset' => 'Đặt lại',
        'previous' => 'Trước',
        'next' => 'Sau',
    ],
    'stats' => [
        'total' => 'Tổng',
        'draft' => 'Nháp',
        'published' => 'Đã xuất bản',
        'archived' => 'Lưu trữ',
    ],
    'filters' => [
        'search' => 'Tìm tiêu đề, slug, phụ đề',
        'all_statuses' => 'Tất cả trạng thái',
        'all_languages' => 'Tất cả ngôn ngữ',
        'all_difficulties' => 'Tất cả độ khó',
        'result_count' => ':from-:to / :total',
        'no_results' => 'Không có khóa học',
    ],
    'language_options' => [
        'ja' => 'Tiếng Nhật',
        'en' => 'Tiếng Anh',
        'vi' => 'Tiếng Việt',
    ],
    'empty' => [
        'title' => 'Không tìm thấy khóa học',
        'description' => 'Tạo bản nháp khóa học tiếng Nhật đầu tiên hoặc đổi bộ lọc.',
    ],
    'table' => [
        'course' => 'Khóa học',
        'status' => 'Trạng thái',
        'level' => 'Cấp độ',
        'structure' => 'Cấu trúc',
        'updated' => 'Cập nhật',
        'actions' => 'Thao tác',
        'lessons' => ':count bài học',
        'modules' => ':count học phần',
        'revisions' => ':count phiên bản',
        'view' => 'Xem',
        'edit' => 'Sửa',
    ],
    'pagination' => [
        'page' => ':current / :last',
        'rows_per_page' => 'Số dòng/trang',
        'first' => 'Trang đầu',
        'last' => 'Trang cuối',
    ],
    'breadcrumbs' => [
        'lms' => 'LMS',
        'courses' => 'Khóa học',
    ],
];
