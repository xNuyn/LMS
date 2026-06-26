<?php

return [
    'head' => '教師レビューキュー',
    'badge' => 'レビューキュー',
    'title' => '教師レビューキュー',
    'description' => '担当クラスの提出、再提出、修正依頼、最近採点した項目を確認します。',
    'metrics' => [
        'to_review' => 'レビュー待ち',
        'resubmitted' => '再提出',
        'needs_revision' => '修正依頼',
        'graded' => '採点済み',
    ],
    'queue' => [
        'title' => '提出キュー',
    ],
    'filters' => [
        'active' => '表示中のクラス: :classroom',
        'all_classes' => 'すべてのクラス',
        'showing_all' => '全クラスの:count件',
        'showing_class' => '選択中クラスの:count件',
    ],
    'tabs' => [
        'to_review' => 'レビュー待ち',
        'resubmitted' => '再提出',
        'needs_revision' => '修正依頼',
        'graded' => '採点済み',
        'all' => 'すべて',
    ],
    'empty' => [
        'to_review' => [
            'title' => 'レビュー待ちはありません',
            'description' => '教師の対応が必要な提出や再提出がここに表示されます。',
        ],
        'resubmitted' => [
            'title' => '再提出はありません',
            'description' => '再レビューが必要な学習者の再提出がここに表示されます。',
        ],
        'needs_revision' => [
            'title' => '修正フォローアップはありません',
            'description' => '返却済みで学習者の修正待ちの提出がここに表示されます。',
        ],
        'graded' => [
            'title' => '採点済みはまだありません',
            'description' => '最近採点または返却した提出が参照用に表示されます。',
        ],
        'all' => [
            'title' => 'キューは空です',
            'description' => '担当クラスに提出、返却、採点済みの提出はありません。',
        ],
    ],
    'item_types' => [
        'assignment' => '課題',
        'quiz' => 'クイズ',
    ],
    'fields' => [
        'classroom' => 'クラス',
        'context' => 'コース / レッスン',
        'submitted_at' => '提出日時',
        'due_at' => '期限',
        'attempt' => ':count回目',
        'attachments' => ':count件のファイル',
    ],
    'values' => [
        'empty' => '利用できません',
        'no_course_context' => 'コース情報なし',
        'no_due_date' => '期限なし',
    ],
    'actions' => [
        'review_submission' => '提出をレビュー',
        'continue_grading' => '採点を続ける',
        'view_feedback' => 'フィードバックを見る',
        'review_quiz' => 'クイズをレビュー',
    ],
];
