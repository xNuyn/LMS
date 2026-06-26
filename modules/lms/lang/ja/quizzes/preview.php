<?php

$show = require __DIR__.'/show.php';

$show['badge'] = 'クイズプレビュー';
$show['head_suffix'] = 'プレビュー';
$show['actions']['back'] = 'クイズに戻る';
$show['question'] = '問題 :number';
$show['points'] = ':points 点';
$show['untitled_question'] = '無題の問題';
$show['fallback_description'] = '受験データを保存せずに学習者のクイズ画面を確認します。';
$show['progress'] = [
    'title' => 'プレビュー進捗',
    'description' => ':total 問中 :answered 問をローカルで回答',
];
$show['settings'] = ['title' => 'ランタイム設定'];
$show['state'] = [
    'ready_title' => 'プレビュー可能',
    'blocked_title' => 'プレビューには設定が必要',
    'ready' => '学習者表示を利用できます',
    'missing_sections' => 'セクションを1つ以上追加してください',
    'missing_items' => '問題項目を1つ以上追加してください',
    'missing_question_snapshots' => '選択した問題を公開してからプレビューしてください',
];
$show['empty']['snapshot'] = '問題スナップショットがありません';

return $show;
