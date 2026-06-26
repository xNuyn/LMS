<?php

return [
    'head' => '教師ダッシュボード',
    'title' => '教師ダッシュボード',
    'description' => 'クラス活動、学習者進捗、未採点提出、期限超過課題を確認します。',
    'empty' => ['title' => '担当クラスがありません', 'description' => '担当またはレポート可能なクラスがここに表示されます。'],
    'metrics' => ['classrooms' => 'クラス', 'learners' => '学習者', 'completion' => '完了率', 'ungraded' => '未採点'],
    'classes' => ['title' => '担当クラス', 'learners' => '名', 'empty_title' => '担当クラスがありません', 'empty' => '教師、アシスタント、監督者として割り当てられたクラスが表示されます。'],
    'progress' => ['title' => '学習者進捗', 'empty_title' => '学習者進捗はありません', 'empty' => '学習者がコースを開始すると進捗が表示されます。'],
    'submissions' => ['title' => '提出レポート', 'counts' => ':submitted 提出 / :graded 採点済み', 'empty_title' => '提出レポートはありません', 'empty' => '公開済みのクラス課題が表示されます。'],
    'ungraded' => ['title' => '未採点キュー', 'empty_title' => '未採点提出はありません', 'empty' => '採点待ちの提出または再提出が表示されます。'],
    'overdue' => ['title' => '期限超過課題', 'missing' => ':count 件未提出', 'empty_title' => '期限超過課題はありません', 'empty' => '期限を過ぎて未提出がある課題が表示されます。'],
];
