<?php

return [
    'head' => 'Thư viện media',
    'badge' => 'Thư viện media',
    'title' => 'Media',
    'description' => 'Tải lên và quản lý hình ảnh, tài liệu, âm thanh, video dùng lại cho nội dung LMS.',
    'actions' => ['upload' => 'Tải lên', 'filter' => 'Lọc', 'reset' => 'Đặt lại', 'previous' => 'Trước', 'next' => 'Sau', 'view' => 'Xem', 'download' => 'Tải xuống'],
    'filters' => ['search' => 'Tìm tiêu đề hoặc tên file', 'all_types' => 'Tất cả loại media', 'result_count' => ':from-:to / :total', 'no_results' => 'Không có media'],
    'form' => ['title' => 'Tiêu đề', 'file' => 'File', 'asset_type' => 'Loại media', 'error_title' => 'Cần kiểm tra upload', 'error_description' => 'Kiểm tra các trường được đánh dấu trước khi tải lên.'],
    'empty' => ['title' => 'Không tìm thấy media', 'description' => 'Tải lên bảng biểu, worksheet, file âm thanh hoặc tài liệu tham khảo.'],
    'table' => ['asset' => 'Media', 'type' => 'Loại', 'size' => 'Dung lượng', 'attachments' => 'Liên kết', 'updated' => 'Cập nhật', 'actions' => 'Thao tác'],
    'pagination' => ['page' => ':current / :last'],
];
