<?php

return [
    'head' => 'LMSクイズ',
    'badge' => '評価作成',
    'title' => 'クイズ',
    'description' => '日本語学習クイズを作成、設定、プレビュー、公開します。',
    'actions' => ['new' => '新規クイズ', 'filter' => '絞り込み', 'reset' => 'リセット', 'previous' => '前へ', 'next' => '次へ'],
    'filters' => ['search' => 'タイトル、説明、シリーズを検索', 'all_statuses' => 'すべてのステータス', 'all_types' => 'すべてのクイズ種別', 'all_visibility' => 'すべての公開範囲', 'all_structure' => 'すべての構成', 'all_series' => 'すべてのシリーズ', 'result_count' => ':from-:to / :total', 'no_results' => 'クイズなし'],
    'empty' => ['title' => 'クイズが見つかりません', 'description' => '日本語クラス用のチェックポイント、練習クイズ、試験を作成してください。'],
    'table' => ['quiz' => 'クイズ', 'status' => 'ステータス', 'type' => '種別', 'visibility' => '公開範囲', 'structure' => '構成', 'updated' => '更新日', 'actions' => '操作', 'sections' => ':count セクション', 'items' => ':count 項目', 'versions' => ':count 版', 'view' => '表示', 'edit' => '編集'],
    'quiz_types' => ['checkpoint' => 'チェックポイント', 'exam' => '試験', 'graded_quiz' => '採点クイズ', 'homework' => '宿題', 'placement_test' => 'プレースメントテスト', 'practice' => '練習', 'survey' => 'アンケート'],
    'visibility_options' => ['private' => '非公開', 'company' => '会社', 'organization' => '組織', 'public' => '公開'],
    'structure_options' => ['has_items' => '問題あり', 'missing_items' => '問題なし', 'has_sections' => 'セクションあり', 'missing_sections' => 'セクションなし', 'has_versions' => 'バージョンあり', 'missing_versions' => 'バージョンなし'],
    'pagination' => ['page' => ':current / :last', 'rows_per_page' => '表示件数', 'first' => '最初のページ', 'last' => '最後のページ'],
];
