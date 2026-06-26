<?php

return [
    'layout' => ['brand' => 'Japanese Study', 'badge' => '受講者', 'nav' => ['home' => 'ホーム', 'classes' => 'クラス', 'assignments' => '課題', 'feedback' => 'フィードバック', 'progress' => '進捗']],
    'course' => ['no_subtitle' => 'クラスのレッスン一覧から学習を進めましょう。'],
    'actions' => ['back_to_class' => 'クラスへ戻る', 'resume' => '学習を再開', 'review' => 'コースを復習', 'start' => '学習を開始'],
    'next' => ['actions' => ['resume' => 'レッスンを続ける', 'review' => 'レッスンを復習', 'start' => '最初のレッスンを開始'], 'empty' => '続けられるレッスンはまだありません。', 'title' => '次のレッスン', 'title_current' => '現在のレッスン', 'title_review' => '復習レッスン'],
    'outline' => [
        'actions' => ['continue' => '続ける', 'continue_quiz' => 'クイズを続ける', 'review_lesson' => '復習', 'start_lesson' => 'レッスンを開始', 'start_quiz' => 'クイズを開始', 'view_result' => '結果を見る'],
        'description' => '続けるレッスンを選びます。現在のレッスンが強調表示されます。',
        'empty_description' => '教師がこのコースにまだレッスンを追加していません。',
        'empty_title' => 'レッスンはまだありません',
        'meta' => ['cards' => ':count 枚', 'minutes' => ':count 分', 'questions' => ':count 問'],
        'status' => ['completed' => '完了', 'current' => '現在', 'in_progress' => '進行中', 'next' => '近日公開', 'available' => '利用可能'],
        'title' => 'レッスン一覧',
    ],
    'progress' => ['description' => 'このコースの完了状況です。', 'title' => '進捗', 'lessons' => ':completed / :total レッスン'],
    'summary' => [
        'badge' => 'ルート',
        'flashcards' => ':count セットのカード',
        'labels' => ['flashcards' => 'カードセット', 'lessons' => 'レッスン', 'minutes' => '目安分数', 'quizzes' => 'クイズ', 'readings' => '読解'],
        'lessons' => ':count レッスン',
        'minutes' => '目安 :count 分',
        'quizzes' => ':count クイズ',
        'readings' => ':count 読解',
        'title' => 'コース概要',
    ],
];
