<?php

return [
    'head' => ':name の課題',
    'badge' => '教師向け課題運用',
    'title' => 'クラス課題',
    'description' => 'このクラスの課題を作成、公開、終了、再開、アーカイブします。',
    'actions' => ['create' => '課題作成', 'publish' => '公開', 'close' => '終了', 'reopen' => '再開', 'archive' => 'アーカイブ', 'back' => 'クラスへ戻る'],
    'forms' => ['create_title' => '課題作成', 'title' => 'タイトル', 'description' => '説明', 'source_type' => 'ソース種別', 'quiz_version' => 'クイズバージョン', 'due_at' => '期限', 'max_score' => '満点', 'pass_score' => '合格点'],
    'table' => ['assignment' => '課題', 'source' => 'ソース', 'due' => '期限', 'score' => '点数', 'status' => 'ステータス', 'activity' => '活動', 'actions' => '操作'],
    'empty' => ['assignments' => '課題はまだありません'],
    'values' => ['empty' => '-'],
];
