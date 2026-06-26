<?php

$create = require __DIR__.'/create.php';

$create['head'] = 'Sửa :title';
$create['badge'] = 'Cấu hình quiz';
$create['title'] = 'Sửa quiz';
$create['description'] = 'Cập nhật cấu hình quiz trước khi xuất bản snapshot phiên bản.';
$create['form']['submit'] = 'Lưu quiz';

return $create;
