<?php

return [
    'layout' => ['brand' => 'Japanese Study', 'badge' => '受講者', 'nav' => ['home' => 'ホーム', 'classes' => 'クラス', 'assignments' => '課題', 'feedback' => 'フィードバック', 'progress' => '進捗']],
    'progress' => ['label' => '完了', 'summary' => ':completed / :total レッスン完了（:rate%）', 'lessons' => ':completed / :total レッスン完了'],
    'hero' => ['eyebrow' => 'クラス詳細', 'next' => '次: :title'],
    'metadata' => ['teacher' => '教師: :name', 'schedule_range' => ':start - :end', 'curriculum_count' => ':count コース'],
    'curriculum' => ['description' => '教師が用意したコース順に学習を進めます。', 'title' => 'カリキュラム', 'empty_title' => 'コースはありません', 'empty' => '有効なコースはまだありません。', 'current' => '現在', 'lessons' => ':completed / :total レッスン', 'state' => ['available' => '利用可能', 'completed' => '完了', 'current' => '現在', 'in_progress' => '進行中', 'next' => '次へ'], 'actions' => ['continue' => '章を続ける', 'start' => '章を始める', 'review' => 'クラスを復習', 'view' => 'レッスンを見る']],
    'assignments' => ['description' => '確認、提出、再提出が必要な課題です。', 'title' => '課題', 'empty_title' => '公開中の課題はありません', 'empty' => '現在の課題は完了しています。次のレッスンに進むか、完了済みの課題を復習しましょう。', 'pending' => '未提出'],
    'availability' => [
        'title' => ['closed' => 'クラスは利用できません', 'ended' => 'クラスは終了しました', 'open' => 'クラスは公開中です', 'upcoming' => 'クラスはまだ開始していません'],
        'message' => ['closed' => 'このクラスでは学習操作を利用できません。', 'ended' => 'このクラスは :date に終了しました。新しい学習と課題操作はロックされています。', 'open' => '学習できます。', 'upcoming' => 'このクラスは :date に開始します。現在は予定とメンバーを確認できます。'],
        'status' => ['closed' => '終了', 'ended' => '終了済み', 'open' => '公開中', 'upcoming' => '開始前'],
        'locked_action' => '開始までロック中',
        'locked_badge' => 'ロック中',
    ],
    'overview' => ['title' => 'クラス概要', 'description' => '次の学習、課題、メンバーを確認できます。', 'next_learning' => '次の学習', 'open_tasks' => '公開中の課題', 'people' => 'メンバー', 'tabs' => ['assignments' => '課題（:count）', 'members' => 'メンバー（:count）']],
    'members' => ['description' => ':count 人が一緒に学習中です。', 'title' => 'クラスメイト', 'empty_title' => 'クラスメイトはいません', 'empty' => '有効なメンバーがここに表示されます。', 'search' => 'メンバーを検索', 'list_label' => 'クラスメンバー一覧', 'no_results_title' => '一致するメンバーはいません', 'no_results' => '別の名前または役割で検索してください。', 'unknown_name' => 'クラスメンバー', 'you' => 'あなた', 'student_code' => 'ID :code', 'joined' => ':date に参加'],
    'actions' => ['open' => '開く', 'continue' => '学習を続ける', 'start' => '学習を始める', 'review' => 'クラスを復習', 'view' => 'レッスンを見る', 'view_curriculum' => 'カリキュラムを見る', 'view_task' => '課題を見る'],
];
