<?php

return [
    'layout' => ['brand' => 'Japanese Study', 'badge' => '受講者', 'nav' => ['home' => 'ホーム', 'classes' => 'クラス', 'assignments' => '課題', 'feedback' => 'フィードバック', 'progress' => '進捗']],
    'detail' => ['eyebrow' => '課題ワークスペース', 'deadline' => '期限', 'no_deadline' => '期限なし', 'max_score' => '満点', 'pass_score' => '合格点', 'no_description' => '課題説明はありません。'],
    'submission' => ['title' => '提出', 'description' => '内容を整理して書き、進捗を保存してから提出します。', 'preview_title' => '提出済みの内容', 'waiting_review' => '教師の確認待ちです。', 'no_text_title' => 'テキスト回答はありません', 'no_text_description' => 'この提出には添付ファイルまたはクイズ受験データのみがあります。', 'placeholder' => '回答を入力してください。', 'latest' => '最新の提出', 'closed_badge' => '終了', 'closed_title' => '提出できません', 'closed' => 'この課題は締切後または終了済みです。'],
    'quiz' => ['description' => '準備ができたらクイズを開始してください。課題の受験はクイズ画面で開きます。', 'question_count' => ':count 問', 'time_limit' => ':minutes 分', 'attempt_limit' => ':count 回まで'],
    'states' => [
        'processing' => ['title' => '提出を保存中', 'description' => '処理が完了するまでこのページを開いたままにしてください。'],
        'success' => ['title' => '提出を更新しました', 'description' => '最新の課題状態を保存しました。'],
        'failure' => ['title' => '提出内容を確認してください', 'description' => '表示された入力エラーを修正して再試行してください。'],
    ],
    'actions' => ['save_draft' => '下書き保存', 'submit' => '提出', 'resubmit' => '再提出', 'start_quiz' => 'クイズを開始', 'review_quiz' => '解答を見直す'],
    'files' => ['title' => '添付ファイル'],
    'history' => ['title' => '提出履歴', 'description' => '保存または提出した内容がここに表示されます。', 'empty_title' => '提出はまだありません', 'empty' => '提出はまだありません。', 'attempt' => ':attempt 回目', 'not_submitted' => '未提出'],
];
