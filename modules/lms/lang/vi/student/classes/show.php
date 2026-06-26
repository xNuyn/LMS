<?php

return [
    'layout' => ['brand' => 'Japanese Study', 'badge' => 'Học viên', 'nav' => ['home' => 'Trang chủ', 'classes' => 'Lớp học', 'assignments' => 'Bài tập', 'feedback' => 'Phản hồi', 'progress' => 'Tiến độ']],
    'progress' => ['label' => 'Hoàn thành', 'summary' => 'Hoàn thành :completed / :total bài học (:rate%)', 'lessons' => 'Đã hoàn thành :completed / :total bài học'],
    'hero' => ['eyebrow' => 'Chi tiết lớp học', 'next' => 'Tiếp theo: :title'],
    'metadata' => ['teacher' => 'Giáo viên: :name', 'schedule_range' => ':start - :end', 'curriculum_count' => ':count chương trình'],
    'curriculum' => ['description' => 'Đi theo lộ trình khóa học giáo viên đã chuẩn bị cho lớp này.', 'title' => 'Chương trình học', 'empty_title' => 'Chưa có khoá học', 'empty' => 'Chưa có khoá học đang hoạt động.', 'current' => 'Đang học', 'lessons' => ':completed / :total bài học', 'state' => ['available' => 'Có thể học', 'completed' => 'Đã hoàn thành', 'current' => 'Đang học', 'in_progress' => 'Đang học dở', 'next' => 'Tiếp theo'], 'actions' => ['continue' => 'Tiếp tục chương', 'start' => 'Bắt đầu chương', 'review' => 'Xem lại lớp', 'view' => 'Xem bài học']],
    'assignments' => ['description' => 'Các bài cần xem, nộp hoặc làm lại.', 'title' => 'Bài tập', 'empty_title' => 'Chưa có bài tập mở', 'empty' => 'Bạn đã xử lý xong bài tập hiện tại. Tiếp tục bài học kế tiếp hoặc xem lại bài đã hoàn thành.', 'pending' => 'Chờ làm'],
    'availability' => [
        'title' => ['closed' => 'Lớp chưa khả dụng', 'ended' => 'Lớp đã kết thúc', 'open' => 'Lớp đang mở', 'upcoming' => 'Lớp chưa tới giờ mở'],
        'message' => ['closed' => 'Lớp hiện chưa mở cho hoạt động học.', 'ended' => 'Lớp đã kết thúc vào :date. Các thao tác học và làm bài mới đã bị khóa.', 'open' => 'Lớp đang mở cho học viên.', 'upcoming' => 'Lớp sẽ mở vào :date. Hiện tại bạn có thể xem lịch và thành viên.'],
        'status' => ['closed' => 'Đã đóng', 'ended' => 'Đã kết thúc', 'open' => 'Đang mở', 'upcoming' => 'Sắp mở'],
        'locked_action' => 'Khóa đến khi lớp mở',
        'locked_badge' => 'Đã khóa',
    ],
    'overview' => ['title' => 'Tổng quan lớp', 'description' => 'Bước học tiếp theo, bài tập và thành viên của lớp.', 'next_learning' => 'Bài học tiếp theo', 'open_tasks' => 'Bài tập mở', 'people' => 'Thành viên', 'tabs' => ['assignments' => 'Bài tập (:count)', 'members' => 'Thành viên (:count)']],
    'members' => ['description' => ':count người đang học cùng bạn.', 'title' => 'Bạn học trong lớp', 'empty_title' => 'Chưa có bạn học', 'empty' => 'Thành viên đang hoạt động sẽ hiện ở đây.', 'search' => 'Tìm thành viên', 'list_label' => 'Danh sách thành viên lớp', 'no_results_title' => 'Không tìm thấy thành viên', 'no_results' => 'Thử tìm bằng tên hoặc vai trò khác.', 'unknown_name' => 'Thành viên lớp', 'you' => 'Bạn', 'student_code' => 'Mã :code', 'joined' => 'Tham gia :date'],
    'actions' => ['open' => 'Mở', 'continue' => 'Tiếp tục học', 'start' => 'Bắt đầu học', 'review' => 'Xem lại lớp', 'view' => 'Xem bài học', 'view_curriculum' => 'Xem chương trình học', 'view_task' => 'Xem bài tập'],
];
