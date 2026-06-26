<?php

return [
    'layout' => ['brand' => 'Japanese Study', 'badge' => '受講者', 'nav' => ['home' => 'ホーム', 'classes' => 'クラス', 'assignments' => '課題', 'feedback' => 'フィードバック', 'progress' => '進捗']],
    'head' => 'マイクラス',
    'title' => 'マイクラス',
    'description' => '参加中のクラスを組織横断で表示します。',
    'fields' => ['code' => 'コード', 'not_available' => '未設定', 'position' => '役割'],
    'actions' => ['open' => '開く'],
    'availability' => [
        'status' => ['closed' => '終了', 'ended' => '終了済み', 'open' => '公開中', 'upcoming' => '開始前'],
        'open' => '学習可能',
        'opens_at' => ':date に開始',
        'ended_at' => ':date に終了',
    ],
    'empty' => ['title' => 'クラスがありません', 'description' => '教師からの招待を承認するとクラスに参加できます。'],
];
