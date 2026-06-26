<?php

return [
    'title' => 'ユーザー',
    'list' => [
        'title' => 'ユーザー管理',
        'empty_title' => 'ユーザーが見つかりません',
        'empty_description' => 'この会社で共同作業するユーザーを招待してください。',
    ],
    'actions' => [
        'invite' => 'ユーザーを招待',
        'update' => 'ユーザーを更新',
        'suspend' => 'ユーザーを停止',
        'activate' => 'ユーザーを有効化',
        'assign_roles' => 'ロールを割り当て',
    ],
    'fields' => [
        'name' => '名前',
        'email' => 'メール',
        'company' => '会社',
        'status' => 'ステータス',
        'role' => 'ロール',
        'privacy_level' => 'プライバシーレベル',
        'preferred_locale' => '優先言語',
        'preferred_answer_language' => '優先回答言語',
        'last_login_at' => '最終ログイン',
    ],
    'status' => [
        'active' => 'アクティブ',
        'suspended' => '停止中',
        'invited' => '招待済み',
        'deleted' => '削除済み',
    ],
];
