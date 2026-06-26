<?php

$show = require __DIR__.'/show.php';

$show['badge'] = 'Quiz preview';
$show['head_suffix'] = 'preview';
$show['actions']['back'] = 'Back to quiz';
$show['question'] = 'Question :number';
$show['points'] = ':points pts';
$show['untitled_question'] = 'Untitled question';
$show['fallback_description'] = 'Preview the learner quiz experience without saving an attempt.';
$show['progress'] = [
    'title' => 'Preview progress',
    'description' => ':answered of :total answered locally',
];
$show['settings'] = ['title' => 'Runtime settings'];
$show['state'] = [
    'ready_title' => 'Preview ready',
    'blocked_title' => 'Preview needs setup',
    'ready' => 'Learner rendering is available',
    'missing_sections' => 'Add at least one section',
    'missing_items' => 'Add at least one question item',
    'missing_question_snapshots' => 'Publish selected questions before preview',
];
$show['empty']['snapshot'] = 'Question snapshot is unavailable';

return $show;
