<?php

return [
    'head' => 'カードデッキライブラリ',
    'badge' => 'カードデッキ',
    'title' => 'カードデッキライブラリ',
    'description' => '再利用できるデッキを管理し、版を公開してレッスンに紐づけます。',
    'actions' => ['new' => 'デッキ作成', 'filter' => '絞り込み', 'reset' => 'リセット', 'previous' => '前へ', 'next' => '次へ'],
    'filters' => ['search' => 'タイトル、説明、言語で検索', 'all_statuses' => '全ステータス', 'all_visibility' => '全公開範囲', 'all_structure' => '全構成', 'result_count' => ':from-:to / :total', 'no_results' => 'フラッシュカードなし'],
    'empty' => ['title' => 'デッキがありません', 'description' => '複数コースで再利用できるフラッシュカードを作成します。'],
    'table' => ['deck' => 'デッキ', 'status' => 'ステータス', 'visibility' => '公開範囲', 'structure' => '構成', 'updated' => '更新', 'actions' => '操作', 'cards' => ':count 枚', 'versions' => ':count 版', 'view' => '表示', 'edit' => '編集'],
    'visibility_options' => ['private' => '非公開', 'company' => '会社', 'organization' => '組織', 'public' => '公開'],
    'structure_options' => ['has_cards' => 'カードあり', 'missing_cards' => 'カードなし', 'has_versions' => '版あり', 'missing_versions' => '版なし'],
    'pagination' => ['page' => ':current / :last', 'rows_per_page' => '行数', 'first' => '先頭', 'last' => '最後'],
];
