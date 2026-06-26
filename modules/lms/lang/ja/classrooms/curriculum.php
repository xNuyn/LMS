<?php

return [
    'head' => ':name のカリキュラム',
    'badge' => 'カリキュラム運用',
    'title' => 'クラスカリキュラム',
    'description' => ':name に公開済みコースリビジョンを追加し、ステータスと表示期間を管理します。',
    'actions' => ['attach' => 'コース追加', 'save' => '保存', 'reorder' => '順序を保存', 'remove' => '削除', 'back' => 'クラスへ戻る', 'upgrade' => 'アップグレード'],
    'badges' => ['newer_revision' => 'v:revision が利用可能'],
    'confirm' => [
        'upgrade' => 'このクラスのコースを v:revision にアップグレードしますか？学習者には新しい公開スナップショットが表示されます。',
        'remove' => 'このコースをクラスカリキュラムから削除しますか？',
    ],
    'forms' => ['attach_title' => '公開済みリビジョンを追加', 'attach_description' => 'このクラスで固定利用するコーススナップショットを選択します。', 'revision' => 'コースリビジョン', 'revision_placeholder' => 'コース/バージョンを選択', 'revision_search' => 'コース名またはバージョンで検索...', 'revision_empty' => '一致するコースがありません', 'revision_loading' => 'コースを検索中...', 'revision_clear' => '選択したコースを解除', 'selected_revision' => 'このスナップショットがクラスに固定されます。', 'starts_at' => '開始日', 'ends_at' => '終了日', 'status' => 'ステータス', 'order' => '順序'],
    'metrics' => ['attached' => '追加済み', 'active' => '有効', 'updates' => '更新あり'],
    'panels' => ['curriculum' => 'カリキュラム順序', 'curriculum_description' => 'このクラスに固定された各コースを管理します。', 'health' => '設定ステータス', 'updates' => '新しいバージョン'],
    'health' => ['has_curriculum' => 'カリキュラム設定済み', 'has_active' => '有効なコースがあります', 'no_updates' => '未対応のバージョン更新はありません'],
    'table' => ['course' => 'コース', 'revision' => 'リビジョン', 'availability' => '表示期間', 'status' => 'ステータス', 'order' => '順序', 'actions' => '操作'],
    'empty' => ['curriculum' => 'カリキュラムは未設定です', 'curriculum_help' => '公開済みコースリビジョンを選択してクラスの学習順序を開始します。', 'updates' => '新しいバージョンはありません'],
    'values' => ['empty' => '-', 'unscheduled' => '常に表示', 'revision' => 'v:revision'],
    'validation' => ['date_order' => '終了日は開始日以降にしてください。'],
    'statuses' => ['active' => '有効', 'archived' => '削除済み', 'closed' => '終了', 'draft' => '下書き', 'scheduled' => '予定済み'],
];
