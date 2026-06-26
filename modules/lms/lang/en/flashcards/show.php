<?php

return [
    'badge' => 'Flashcard overview',
    'fallback_description' => 'Manage cards, published versions, and lesson usage.',
    'actions' => ['edit' => 'Edit', 'archive' => 'Archive', 'publish_version' => 'Publish v:version', 'add_card' => 'Add card', 'save_card' => 'Save card', 'delete_card' => 'Delete card', 'move_up' => 'Move up', 'move_down' => 'Move down'],
    'metrics' => ['cards' => 'Cards', 'versions' => 'Versions', 'publish_state' => 'Publish'],
    'panels' => ['cards' => 'Cards', 'versions' => 'Version history'],
    'cards' => ['add_title' => 'Add new card'],
    'labels' => ['front' => 'Front', 'back' => 'Back', 'hint' => 'Hint', 'media_json' => 'Media JSON', 'order' => 'Order', 'version' => 'Version', 'cards' => 'Cards', 'published_at' => 'Published', 'usage' => 'Usage'],
    'empty' => ['cards' => 'No cards', 'cards_description' => 'Add at least one card before publishing.', 'versions' => 'No versions', 'versions_description' => 'Publish the deck to lock a lesson-ready snapshot.'],
    'publish' => ['published_clean' => 'No unpublished changes', 'unpublished_changes' => 'Unpublished changes', 'validation_error_title' => 'Flashcard deck cannot be published', 'errors' => ['missing_cards' => 'Add at least one card before publishing.', 'no_unpublished_changes' => 'This flashcard deck has no unpublished changes.']],
    'values' => ['latest' => 'Latest', 'lesson_bindings' => ':count lessons'],
    'visibility_options' => ['private' => 'Private', 'company' => 'Company', 'organization' => 'Organization', 'public' => 'Public'],
    'dialogs' => ['publish_title' => 'Publish flashcard deck v:version?', 'publish_description' => 'Publishing freezes the card list as snapshot v:version for lesson runtime.', 'publish_confirm' => 'Publish', 'archive_title' => 'Archive flashcard deck?', 'archive_description' => 'An archived deck cannot be edited or published again.', 'archive_confirm' => 'Archive'],
];
