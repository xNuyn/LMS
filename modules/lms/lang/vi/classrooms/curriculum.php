<?php

return [
    'head' => 'Giáo trình :name',
    'badge' => 'Vận hành giáo trình',
    'title' => 'Giáo trình lớp học',
    'description' => 'Gắn phiên bản khóa học đã xuất bản cho :name, kiểm soát trạng thái và thời gian hiển thị.',
    'actions' => ['attach' => 'Gắn khóa học', 'save' => 'Lưu', 'reorder' => 'Lưu thứ tự', 'remove' => 'Gỡ khỏi lớp', 'back' => 'Về lớp học', 'upgrade' => 'Nâng cấp'],
    'badges' => ['newer_revision' => 'Có v:revision mới'],
    'confirm' => [
        'upgrade' => 'Nâng cấp khóa học trong lớp lên v:revision? Học viên sẽ thấy snapshot đã xuất bản mới.',
        'remove' => 'Gỡ khóa học này khỏi giáo trình lớp?',
    ],
    'forms' => ['attach_title' => 'Gắn phiên bản đã xuất bản', 'attach_description' => 'Chọn snapshot khóa học để lớp học sử dụng ổn định.', 'revision' => 'Phiên bản khóa học', 'revision_placeholder' => 'Chọn khóa học/version', 'revision_search' => 'Tìm theo tên khóa học hoặc version...', 'revision_empty' => 'Không tìm thấy khóa học phù hợp', 'revision_loading' => 'Đang tìm khóa học...', 'revision_clear' => 'Bỏ chọn khóa học', 'selected_revision' => 'Snapshot này sẽ được pin vào lớp khi gắn.', 'starts_at' => 'Bắt đầu', 'ends_at' => 'Kết thúc', 'status' => 'Trạng thái', 'order' => 'Thứ tự'],
    'metrics' => ['attached' => 'Đã gắn', 'active' => 'Đang mở', 'updates' => 'Có bản mới'],
    'panels' => ['curriculum' => 'Lộ trình giáo trình', 'curriculum_description' => 'Quản lý từng khóa học đang được pin vào lớp.', 'health' => 'Trạng thái thiết lập', 'updates' => 'Phiên bản mới'],
    'health' => ['has_curriculum' => 'Đã có giáo trình', 'has_active' => 'Có ít nhất một khóa đang mở', 'no_updates' => 'Không còn bản mới cần xử lý'],
    'table' => ['course' => 'Khóa học', 'revision' => 'Phiên bản', 'availability' => 'Thời gian hiển thị', 'status' => 'Trạng thái', 'order' => 'Thứ tự', 'actions' => 'Thao tác'],
    'empty' => ['curriculum' => 'Chưa gắn giáo trình', 'curriculum_help' => 'Chọn một phiên bản khóa học đã xuất bản để bắt đầu lộ trình lớp.', 'updates' => 'Không có phiên bản mới'],
    'values' => ['empty' => '-', 'unscheduled' => 'Luôn hiển thị', 'revision' => 'v:revision'],
    'validation' => ['date_order' => 'Ngày kết thúc phải sau hoặc bằng ngày bắt đầu.'],
    'statuses' => ['active' => 'Đang mở', 'archived' => 'Đã gỡ', 'closed' => 'Đã đóng', 'draft' => 'Nháp', 'scheduled' => 'Đã lên lịch'],
];
