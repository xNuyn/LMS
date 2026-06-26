<?php

return [
    'head' => 'メディアライブラリ',
    'badge' => 'メディアライブラリ',
    'title' => 'メディア',
    'description' => 'LMSコンテンツで再利用する画像、文書、音声、動画をアップロードして管理します。',
    'actions' => ['upload' => 'アップロード', 'filter' => '絞り込み', 'reset' => 'リセット', 'previous' => '前へ', 'next' => '次へ', 'view' => '表示', 'download' => 'ダウンロード'],
    'filters' => ['search' => 'タイトルまたはファイル名を検索', 'all_types' => 'すべてのメディア種別', 'result_count' => ':from-:to / :total', 'no_results' => 'メディアなし'],
    'form' => ['title' => 'タイトル', 'file' => 'ファイル', 'asset_type' => 'メディア種別', 'error_title' => 'アップロードの確認が必要です', 'error_description' => 'アップロード前に強調表示された項目を確認してください。'],
    'empty' => ['title' => 'メディアアセットが見つかりません', 'description' => '図表、ワークシート、音声ファイル、参考資料をアップロードしてください。'],
    'table' => ['asset' => 'アセット', 'type' => '種別', 'size' => 'サイズ', 'attachments' => '添付', 'updated' => '更新日', 'actions' => '操作'],
    'pagination' => ['page' => ':current / :last'],
];
