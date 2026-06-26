<?php

$create = require __DIR__.'/create.php';

$create['head'] = '問題を編集';
$create['badge'] = '問題下書き';
$create['title'] = '問題を編集';
$create['description'] = '新しい不変バージョンを公開する前に問題下書きを更新します。';
$create['form']['submit'] = '問題を保存';

return $create;
