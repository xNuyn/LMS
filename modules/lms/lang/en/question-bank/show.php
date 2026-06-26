<?php

return [
    'head' => 'Question detail',
    'badge' => 'Question detail',
    'actions' => ['edit' => 'Edit', 'publish' => 'Publish', 'compare' => 'Compare versions'],
    'panels' => ['metadata' => 'Metadata', 'prompt' => 'Prompt', 'versions' => 'Version history'],
    'labels' => ['type' => 'Type', 'status' => 'Status', 'subject' => 'Subject', 'level' => 'Level', 'topic' => 'Topic', 'points' => 'Points', 'difficulty' => 'Difficulty', 'visibility' => 'Visibility', 'version' => 'v:version', 'created' => 'Created'],
    'empty' => ['versions' => 'No published versions yet'],
    'values' => ['empty' => '-'],
    'dialogs' => ['publish_title' => 'Publish question version?', 'publish_description' => 'Publishing freezes this question as an immutable snapshot for quiz usage.', 'publish_confirm' => 'Publish'],
];
