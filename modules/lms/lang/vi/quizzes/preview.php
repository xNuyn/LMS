<?php

$show = require __DIR__.'/show.php';

$show['badge'] = 'Xem trước quiz';
$show['head_suffix'] = 'xem trước';
$show['actions']['back'] = 'Quay lại quiz';
$show['question'] = 'Câu :number';
$show['points'] = ':points điểm';
$show['untitled_question'] = 'Câu hỏi chưa có tiêu đề';
$show['fallback_description'] = 'Xem trải nghiệm làm quiz của học viên mà không lưu attempt.';
$show['progress'] = [
    'title' => 'Tiến độ xem trước',
    'description' => ':answered/:total câu đã trả lời cục bộ',
];
$show['settings'] = ['title' => 'Cấu hình runtime'];
$show['state'] = [
    'ready_title' => 'Có thể xem trước',
    'blocked_title' => 'Cần hoàn tất trước khi xem',
    'ready' => 'Có thể render như học viên',
    'missing_sections' => 'Thêm ít nhất một phần',
    'missing_items' => 'Thêm ít nhất một câu hỏi',
    'missing_question_snapshots' => 'Xuất bản câu hỏi đã chọn trước khi xem trước',
];
$show['empty']['snapshot'] = 'Chưa có snapshot câu hỏi';

return $show;
