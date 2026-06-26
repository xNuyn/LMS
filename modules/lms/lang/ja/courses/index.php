<?php

return [
    'head' => 'LMSコース',
    'badge' => 'コンテンツ作成',
    'title' => 'コース',
    'description' => '日本語学習コースの下書き、公開版、モジュール、レッスン構成を管理します。',
    'actions' => [
        'new' => '新規コース',
        'filter' => '絞り込み',
        'reset' => 'リセット',
        'previous' => '前へ',
        'next' => '次へ',
    ],
    'stats' => [
        'total' => '合計',
        'draft' => '下書き',
        'published' => '公開済み',
        'archived' => 'アーカイブ',
    ],
    'filters' => [
        'search' => 'タイトル、スラッグ、サブタイトルを検索',
        'all_statuses' => 'すべてのステータス',
        'all_languages' => 'すべての言語',
        'all_difficulties' => 'すべての難易度',
        'result_count' => ':from-:to / :total',
        'no_results' => 'コースなし',
    ],
    'language_options' => [
        'ja' => '日本語',
        'en' => '英語',
        'vi' => 'ベトナム語',
    ],
    'empty' => [
        'title' => 'コースが見つかりません',
        'description' => '最初の日本語コース下書きを作成するか、フィルターを調整してください。',
    ],
    'table' => [
        'course' => 'コース',
        'status' => 'ステータス',
        'level' => 'レベル',
        'structure' => '構成',
        'updated' => '更新日',
        'actions' => '操作',
        'lessons' => ':count レッスン',
        'modules' => ':count モジュール',
        'revisions' => ':count リビジョン',
        'view' => '表示',
        'edit' => '編集',
    ],
    'pagination' => [
        'page' => ':current / :last',
        'rows_per_page' => '表示件数',
        'first' => '最初のページ',
        'last' => '最後のページ',
    ],
    'breadcrumbs' => [
        'lms' => 'LMS',
        'courses' => 'コース',
    ],
];
