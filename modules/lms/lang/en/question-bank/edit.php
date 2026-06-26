<?php

$create = require __DIR__.'/create.php';

$create['head'] = 'Edit Question';
$create['badge'] = 'Question draft';
$create['title'] = 'Edit question';
$create['description'] = 'Update the question draft before publishing a new immutable version.';
$create['form']['submit'] = 'Save question';

return $create;
