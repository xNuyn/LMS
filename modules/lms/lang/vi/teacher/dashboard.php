<?php

return [
    'head' => 'Bảng điều khiển giáo viên',
    'title' => 'Bảng điều khiển giáo viên',
    'description' => 'Theo dõi hoạt động lớp, tiến độ học viên, bài chưa chấm và bài quá hạn.',
    'empty' => ['title' => 'Chưa có lớp giảng dạy', 'description' => 'Các lớp bạn dạy hoặc có quyền xem báo cáo sẽ xuất hiện tại đây.'],
    'metrics' => ['classrooms' => 'Lớp', 'learners' => 'Học viên', 'completion' => 'Hoàn thành', 'ungraded' => 'Chưa chấm'],
    'classes' => ['title' => 'Lớp đang dạy', 'learners' => 'học viên', 'empty_title' => 'Chưa có lớp giảng dạy', 'empty' => 'Lớp được phân công sẽ xuất hiện sau khi bạn là giáo viên, trợ giảng hoặc giám sát.'],
    'progress' => ['title' => 'Tiến độ học viên', 'empty_title' => 'Chưa có tiến độ học viên', 'empty' => 'Tiến độ sẽ xuất hiện sau khi học viên bắt đầu học.'],
    'submissions' => ['title' => 'Báo cáo bài nộp', 'counts' => ':submitted đã nộp / :graded đã chấm', 'empty_title' => 'Chưa có báo cáo bài nộp', 'empty' => 'Bài tập đã phát hành trong lớp sẽ xuất hiện tại đây.'],
    'ungraded' => ['title' => 'Hàng đợi chưa chấm', 'empty_title' => 'Không có bài chờ chấm', 'empty' => 'Bài đã nộp hoặc nộp lại đang chờ chấm sẽ xuất hiện tại đây.'],
    'overdue' => ['title' => 'Bài quá hạn', 'missing' => ':count chưa nộp', 'empty_title' => 'Không có bài quá hạn', 'empty' => 'Bài tập đã quá hạn và thiếu bài nộp sẽ xuất hiện tại đây.'],
];
