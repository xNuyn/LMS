<?php

$create = require __DIR__.'/create.php';

$create['head'] = 'Edit :title';
$create['badge'] = 'Quiz settings';
$create['title'] = 'Edit quiz';
$create['description'] = 'Update quiz settings before publishing a version snapshot.';
$create['form']['submit'] = 'Save quiz';

return $create;
