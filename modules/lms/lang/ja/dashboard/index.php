<?php

return [
    'head' => 'LMS ダッシュボード',
    'badge' => '運用',
    'title' => 'LMS ダッシュボード',
    'description' => '権限に応じて、日本語学習の教材、クラス、評価、採点待ちを確認する運用画面です。',
    'actions' => [
        'open' => '開く',
        'new_course' => 'コース作成',
        'new_classroom' => 'クラス作成',
        'new_quiz' => 'クイズ作成',
        'new_flashcard_deck' => 'カードデッキ作成',
    ],
    'metrics' => [
        'content' => [
            'label' => '教材ライブラリ',
            'context' => ':count 件公開中',
        ],
        'classrooms' => [
            'label' => 'クラス',
            'context' => ':count 件アクティブ',
        ],
        'assignments' => [
            'label' => '課題',
            'context' => ':count 件受付中',
        ],
        'review' => [
            'label' => '採点待ち',
            'context' => ':count 件期限超過',
        ],
    ],
    'workspaces' => [
        'content' => [
            'title' => '教材スタジオ',
            'description' => 'カリキュラム担当者向けのコース、クイズ、再利用可能な学習素材です。',
            'primary' => 'コース',
            'secondary' => 'クイズ',
        ],
        'classrooms' => [
            'title' => 'クラス運用',
            'description' => 'クラス設定、学習者、課題、運用状態を一か所で管理します。',
            'primary' => 'クラス',
            'secondary' => '受付中課題',
        ],
        'assessment' => [
            'title' => '評価バンク',
            'description' => 'レベル判定や練習用のクイズ、問題、カードを管理します。',
            'primary' => 'クイズ',
            'secondary' => '教材',
        ],
        'flashcards' => [
            'title' => 'カードデッキライブラリ',
            'description' => 'デッキ、カード、レッスン用公開版を管理します。',
            'primary' => 'デッキ',
            'secondary' => 'カード',
        ],
        'teaching' => [
            'title' => '採点レビュー',
            'description' => '提出物、期限超過、クラス単位の学習シグナルを確認します。',
            'primary' => '要採点',
            'secondary' => '期限超過',
        ],
    ],
    'capabilities' => [
        'title' => '有効な権限',
        'content' => '教材',
        'create' => '作成',
        'classrooms' => 'クラス',
        'grading' => '採点',
        'reports' => 'レポート',
        'media' => 'メディア',
    ],
    'quick_access' => [
        'title' => 'クイックアクセス',
        'empty' => 'このロールで利用できる補助アクションはありません。',
        'media' => 'メディアライブラリ',
        'question_bank' => '問題バンク',
        'flashcards' => 'カードデッキライブラリ',
        'new_question' => '問題作成',
        'ungraded' => '未採点の提出物',
        'overdue' => '期限超過の課題',
        'organization_reports' => '組織レポート',
    ],
    'locked' => [
        'title' => 'ダッシュボードを表示できません',
        'description' => 'このアカウントには LMS ダッシュボードへのアクセス権限がありません。',
    ],
    'empty' => [
        'title' => '利用できる LMS ワークスペースがありません',
        'description' => 'ダッシュボードは開けますが、LMS ワークスペース権限がまだ割り当てられていません。',
    ],
];
