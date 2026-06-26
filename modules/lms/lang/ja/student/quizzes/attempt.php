<?php

return [
    'layout' => [
        'brand' => 'Japanese Study',
        'badge' => '受講者',
        'nav' => [
            'home' => 'ホーム',
            'classes' => 'クラス',
            'assignments' => '課題',
            'feedback' => 'フィードバック',
            'progress' => '進捗',
        ],
    ],
    'head' => 'クイズ',
    'eyebrow' => 'クイズ',
    'fallback_title' => 'クイズ受験',
    'fallback_description' => '提出前に各設問へ回答してください。',
    'question' => '設問 :number',
    'untitled_question' => '無題の設問',
    'points' => ':points 点',
    'actions' => ['save' => '保存', 'submit' => '提出', 'submitting' => '提出中...'],
    'errors' => ['save_drafts_failed' => '下書きを保存できませんでした。もう一度お試しください。'],
    'progress' => ['title' => '進捗', 'description' => ':total 問中 :answered 問回答済み'],
    'timing' => ['title' => '時間', 'ends_at' => ':time まで', 'no_limit' => '時間制限なし', 'time_limit' => '制限: :minutes 分', 'attempt_limit' => '受験回数: :attempt / :limit', 'attempt_unlimited' => '受験回数: :attempt / 無制限', 'last_saved' => '最終保存: :time', 'not_saved' => '未保存'],
    'countdown' => [
        'submitting' => '自動提出中...',
        'expired' => '時間切れ',
        'stages' => [
            'steady' => '順調',
            'half' => '残り半分',
            'low' => '残りわずか',
            'critical' => '最後の10%',
            'expired' => '時間切れ',
        ],
    ],
    'navigation' => [
        'title' => '設問マップ',
        'description' => 'クリックして設問へ移動',
        'saved' => '保存済み',
        'unsaved' => '未保存',
        'unanswered' => '未回答',
    ],
];
