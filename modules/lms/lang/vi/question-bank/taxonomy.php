<?php

return [
    'head' => 'Phân loại câu hỏi',
    'title' => 'Phân loại câu hỏi',
    'description' => 'Quản lý môn học, cấp độ và chủ đề dùng cho bộ lọc câu hỏi và nhập dữ liệu.',
    'actions' => ['back' => 'Về ngân hàng câu hỏi', 'create' => 'Tạo'],
    'types' => ['subject' => 'Môn học', 'level' => 'Cấp độ', 'topic' => 'Chủ đề'],
    'filters' => ['search' => 'Tìm taxonomy theo tên, mã hoặc môn học'],
    'form' => ['type' => 'Loại', 'name' => 'Tên', 'code' => 'Mã', 'subject' => 'Môn học', 'order' => 'Thứ tự'],
    'table' => ['name' => 'Tên', 'code' => 'Mã', 'questions' => 'Câu hỏi', 'no_results' => 'Không có taxonomy phù hợp'],
];
