<?php

$create = require __DIR__.'/create.php';

$create['head'] = ':titleを編集';
$create['badge'] = 'クイズ設定';
$create['title'] = 'クイズを編集';
$create['description'] = 'バージョンスナップショットを公開する前にクイズ設定を更新します。';
$create['form']['submit'] = 'クイズを保存';

return $create;
