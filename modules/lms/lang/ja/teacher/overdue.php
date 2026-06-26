<?php

return [
    'head' => '期限超過課題',
    'badge' => '期限超過管理',
    'title' => '期限超過課題',
    'description' => '担当クラスで期限を過ぎた公開済み課題と提出状況を確認します。',
    'filters' => [
        'active' => '表示中のクラス: :classroom',
        'all_classes' => 'すべてのクラス',
        'showing_all' => '全クラスの期限超過課題 :count 件',
        'showing_class' => '選択中クラスの期限超過課題 :count 件',
    ],
    'metrics' => [
        'assignments' => '期限超過課題',
        'missing' => '未提出',
        'oldest_due' => '最も古い期限',
        'helpers' => [
            'affected' => ':count 件の学習者割当が対象',
            'all_classes' => ':count クラス全体',
            'oldest_due' => '最も早い期限で判定',
            'selected_class' => '選択中のクラス内',
        ],
    ],
    'list' => [
        'title' => '期限超過一覧',
        'missing' => ':count 件未提出',
        'empty_title' => '期限超過課題はありません',
        'empty' => '期限を過ぎた公開課題はありません。',
        'empty_filtered_title' => 'このクラスに期限超過課題はありません',
        'empty_filtered' => '別のクラスを選ぶか、すべてのクラスに戻して確認してください。',
    ],
    'fields' => [
        'classroom' => 'クラス',
        'due_at' => '期限',
        'submissions' => '提出',
        'submission_counts' => ':submitted/:total 提出済み',
        'submission_rate' => ':rate% 提出済み',
    ],
    'statuses' => [
        'overdue' => '期限超過',
    ],
    'actions' => [
        'open_class' => 'クラスを開く',
    ],
    'values' => [
        'empty' => '-',
    ],
];
