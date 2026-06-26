<?php

return [
    'head' => '問題バンク',
    'badge' => '評価コンテンツ',
    'title' => '問題バンク',
    'description' => '再利用可能な日本語評価問題、分類、バージョンスナップショットを管理します。',
    'actions' => ['new' => '新規問題', 'import' => 'CSVインポート', 'taxonomy' => '分類', 'filter' => '絞り込み', 'reset' => 'リセット', 'previous' => '前へ', 'next' => '次へ'],
    'filters' => ['search' => '問題文を検索', 'all_statuses' => 'すべてのステータス', 'all_types' => 'すべての問題種別', 'all_subjects' => 'すべての科目', 'all_levels' => 'すべてのレベル', 'all_topics' => 'すべてのトピック', 'all_series' => 'すべてのシリーズ', 'result_count' => ':from-:to / :total', 'no_results' => '問題なし'],
    'empty' => ['title' => '問題が見つかりません', 'description' => 'クイズやプレースメント確認用の再利用問題を作成してください。'],
    'table' => ['question' => '問題', 'status' => 'ステータス', 'taxonomy' => '分類', 'points' => '点数', 'updated' => '更新日', 'actions' => '操作', 'version' => ':count 版', 'versions' => ':count 版', 'view' => '表示', 'edit' => '編集'],
    'question_types' => ['single_choice' => '単一選択', 'multiple_choice' => '複数選択', 'true_false' => '正誤', 'short_answer' => '短答', 'essay' => '記述', 'fill_blank' => '穴埋め', 'matching' => 'マッチング', 'ordering' => '並べ替え', 'numeric' => '数値', 'listening' => 'リスニング', 'audio_response' => '音声回答', 'file_upload' => 'ファイル提出'],
    'pagination' => ['page' => ':current / :last', 'rows_per_page' => '表示件数'],
];
