<?php

return [
    'badge' => 'フラッシュカード概要',
    'fallback_description' => 'カード、公開版、レッスン利用状況を管理します。',
    'actions' => ['edit' => '編集', 'archive' => 'アーカイブ', 'publish_version' => 'v:version を公開', 'add_card' => 'カード追加', 'save_card' => 'カード保存', 'delete_card' => 'カード削除', 'move_up' => '上へ', 'move_down' => '下へ'],
    'metrics' => ['cards' => 'カード', 'versions' => '版', 'publish_state' => '公開'],
    'panels' => ['cards' => 'カード一覧', 'versions' => '版履歴'],
    'cards' => ['add_title' => '新しいカードを追加'],
    'labels' => ['front' => '表', 'back' => '裏', 'hint' => 'ヒント', 'media_json' => 'Media JSON', 'order' => '順序', 'version' => '版', 'cards' => 'カード', 'published_at' => '公開日時', 'usage' => '利用'],
    'empty' => ['cards' => 'カードがありません', 'cards_description' => '公開前に少なくとも1枚追加してください。', 'versions' => '版がありません', 'versions_description' => 'デッキを公開してレッスン用スナップショットを固定します。'],
    'publish' => ['published_clean' => '未公開変更なし', 'unpublished_changes' => '未公開変更あり', 'validation_error_title' => 'フラッシュカードを公開できません', 'errors' => ['missing_cards' => '公開前に少なくとも1枚追加してください。', 'no_unpublished_changes' => 'このデッキには未公開変更がありません。']],
    'values' => ['latest' => '最新', 'lesson_bindings' => ':count レッスン'],
    'visibility_options' => ['private' => '非公開', 'company' => '会社', 'organization' => '組織', 'public' => '公開'],
    'dialogs' => ['publish_title' => 'フラッシュカード v:version を公開しますか？', 'publish_description' => '公開するとカード一覧が v:version のスナップショットとして固定されます。', 'publish_confirm' => '公開', 'archive_title' => 'デッキをアーカイブしますか？', 'archive_description' => 'アーカイブしたデッキは編集や再公開ができません。', 'archive_confirm' => 'アーカイブ'],
];
