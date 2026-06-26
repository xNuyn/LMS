<?php

return [
    'head_title' => 'Lỗi :status',
    'eyebrow' => 'Lỗi :status',
    'actions' => [
        'dashboard' => 'Về dashboard',
        'back' => 'Quay lại',
    ],
    'sample' => [
        'head_title' => 'Mẫu màn lỗi',
        'title' => 'Mẫu màn lỗi',
        'description' => 'Các điểm mở tham khảo cho màn lỗi 4xx và 500 được render qua exception handler của ứng dụng.',
        'open' => 'Mở :status',
        'bad_request' => 'Yêu cầu lỗi',
        'forbidden' => 'Bị chặn quyền',
        'not_found' => 'Không tìm thấy',
        'server_error' => 'Lỗi máy chủ',
    ],
    'statuses' => [
        400 => [
            'title' => 'Yêu cầu không hợp lệ',
            'description' => 'Không thể xử lý yêu cầu. Hãy kiểm tra URL hoặc dữ liệu đã gửi rồi thử lại.',
        ],
        401 => [
            'title' => 'Cần đăng nhập',
            'description' => 'Hãy đăng nhập trước khi mở màn hình này.',
        ],
        403 => [
            'title' => 'Từ chối truy cập',
            'description' => 'Tài khoản của bạn không có quyền mở tài nguyên này.',
        ],
        404 => [
            'title' => 'Không tìm thấy trang',
            'description' => 'Trang có thể đã được chuyển, bị xóa hoặc chưa từng tồn tại.',
        ],
        419 => [
            'title' => 'Phiên đã hết hạn',
            'description' => 'Hãy tải lại trang và gửi form một lần nữa.',
        ],
        429 => [
            'title' => 'Quá nhiều yêu cầu',
            'description' => 'Hãy chờ một lúc trước khi thử lại.',
        ],
        500 => [
            'title' => 'Lỗi máy chủ',
            'description' => 'Ứng dụng gặp lỗi không mong muốn khi xử lý yêu cầu.',
        ],
        503 => [
            'title' => 'Dịch vụ tạm thời không khả dụng',
            'description' => 'Ứng dụng tạm thời không khả dụng. Hãy thử lại sau.',
        ],
    ],
];
