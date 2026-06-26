<?php

return [
    'badge' => 'Tổng quan flashcard',
    'fallback_description' => 'Quản lý thẻ, phiên bản xuất bản và trạng thái sử dụng.',
    'actions' => ['edit' => 'Sửa', 'archive' => 'Lưu trữ', 'publish_version' => 'Xuất bản v:version', 'add_card' => 'Thêm thẻ', 'save_card' => 'Lưu thẻ', 'delete_card' => 'Xóa thẻ', 'move_up' => 'Đưa lên', 'move_down' => 'Đưa xuống'],
    'metrics' => ['cards' => 'Thẻ', 'versions' => 'Phiên bản', 'publish_state' => 'Xuất bản'],
    'panels' => ['cards' => 'Danh sách thẻ', 'versions' => 'Lịch sử phiên bản'],
    'cards' => ['add_title' => 'Thêm thẻ mới'],
    'labels' => ['front' => 'Mặt trước', 'back' => 'Mặt sau', 'hint' => 'Gợi ý', 'media_json' => 'Media JSON', 'order' => 'Thứ tự', 'version' => 'Phiên bản', 'cards' => 'Thẻ', 'published_at' => 'Đã xuất bản', 'usage' => 'Đang dùng'],
    'empty' => ['cards' => 'Chưa có thẻ', 'cards_description' => 'Thêm ít nhất một thẻ trước khi xuất bản.', 'versions' => 'Chưa có phiên bản', 'versions_description' => 'Xuất bản deck để khóa snapshot cho bài học.'],
    'publish' => ['published_clean' => 'Không có thay đổi mới', 'unpublished_changes' => 'Có thay đổi chưa xuất bản', 'validation_error_title' => 'Chưa thể xuất bản flashcard', 'errors' => ['missing_cards' => 'Cần thêm ít nhất một thẻ trước khi xuất bản.', 'no_unpublished_changes' => 'Bộ flashcard này chưa có thay đổi mới để xuất bản.']],
    'values' => ['latest' => 'Mới nhất', 'lesson_bindings' => ':count bài học'],
    'visibility_options' => ['private' => 'Riêng tư', 'company' => 'Công ty', 'organization' => 'Tổ chức', 'public' => 'Công khai'],
    'dialogs' => ['publish_title' => 'Xuất bản flashcard v:version?', 'publish_description' => 'Xuất bản sẽ đóng băng danh sách thẻ thành snapshot v:version để bài học sử dụng.', 'publish_confirm' => 'Xuất bản', 'archive_title' => 'Lưu trữ bộ flashcard?', 'archive_description' => 'Deck đã lưu trữ không thể chỉnh sửa hoặc xuất bản version mới.', 'archive_confirm' => 'Lưu trữ'],
];
