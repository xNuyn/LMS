<?php

return [
    'head' => '問題分類',
    'title' => '問題分類',
    'description' => '問題フィルターとインポートで使用する科目、レベル、トピックを管理します。',
    'actions' => ['back' => '問題バンクへ戻る', 'create' => '作成'],
    'types' => ['subject' => '科目', 'level' => 'レベル', 'topic' => 'トピック'],
    'filters' => ['search' => '名前、コード、科目で分類を検索'],
    'form' => ['type' => '種別', 'name' => '名前', 'code' => 'コード', 'subject' => '科目', 'order' => '順序'],
    'table' => ['name' => '名前', 'code' => 'コード', 'questions' => '問題', 'no_results' => '一致する分類はありません'],
];
