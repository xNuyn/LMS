<?php

return [
    'head' => ':name 分析',
    'eyebrow' => '教師クラス詳細',
    'actions' => [
        'back' => '担当クラス',
        'continue_grading' => '採点を続ける',
        'review_quiz' => 'クイズ採点',
        'review_submission' => '採点する',
        'view_feedback' => 'フィードバックを見る',
    ],
    'statuses' => [
        'active' => '有効',
        'archived' => 'アーカイブ',
        'closed' => '終了',
        'draft' => '下書き',
    ],
    'periods' => [
        'current' => '実施中',
        'ended' => '終了',
        'undated' => '日程未設定',
        'upcoming' => '開始予定',
    ],
    'positions' => [
        'assistant_teacher' => 'アシスタント',
        'supervisor' => '監督者',
        'teacher' => '教師',
    ],
    'classroom' => [
        'no_activity' => '活動はまだありません',
        'no_dates' => '日程未設定',
    ],
    'signals' => [
        'active_learners' => '活動中の学習者',
        'completion' => '平均進捗',
        'last_activity' => '最終活動',
    ],
    'metrics' => [
        'completion' => '進捗',
        'learners' => '学習者',
        'overdue' => '期限超過',
        'ungraded' => '採点待ち',
        'helpers' => [
            'active_learners' => ':count名が活動中',
            'assignments' => ':count件の公開/終了課題',
            'missing_work' => ':count件未提出',
            'pending_submissions' => ':count件の処理待ち提出',
        ],
    ],
    'progress' => [
        'title' => '学習者進捗',
        'learner' => '学習者',
        'lessons' => 'レッスン',
        'completion' => '完了率',
        'last_activity' => '最終活動',
        'empty_title' => '学習者進捗はありません',
        'empty' => 'このクラスで学習者がコースを開始すると進捗が表示されます。',
        'statuses' => [
            'completed' => '完了',
            'in_progress' => '進行中',
            'not_started' => '未開始',
        ],
    ],
    'submissions' => [
        'title' => '課題レポート',
        'assignment' => '課題',
        'due_at' => '期限',
        'submitted' => '提出済み',
        'graded' => '採点済み',
        'rate' => '採点率',
        'empty_title' => '課題はありません',
        'empty' => '公開済みのクラス課題が表示されます。',
    ],
    'ungraded' => [
        'title' => '採点キュー',
        'empty_title' => '未採点提出はありません',
        'empty' => '採点待ちの提出または再提出が表示されます。',
    ],
    'overdue' => [
        'title' => '期限超過課題',
        'missing' => ':count 件未提出',
        'empty_title' => '期限超過課題はありません',
        'empty' => '期限を過ぎて未提出がある課題が表示されます。',
    ],
    'values' => [
        'empty' => '-',
        'untitled' => '無題',
    ],
];
