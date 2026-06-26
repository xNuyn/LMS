<?php

return [
    'title' => '設定',
    'profile' => [
        'title' => 'プロフィール',
        'description' => 'プロフィール情報と言語設定を管理します。',
        'fields' => [
            'name' => '名前',
            'email' => 'メールアドレス',
            'preferred_locale' => '表示言語',
            'preferred_answer_language' => '回答言語の優先設定',
        ],
        'actions' => [
            'save' => 'プロフィールを保存',
        ],
        'photo' => [
            'title' => 'プロフィール写真',
            'description' => '新しいアバターをアップロード (JPG、PNG、WEBP、最大 2MB)',
            'uploading' => 'アップロード中...',
            'upload_btn' => 'アバターをアップロード',
            'success' => 'アバターが正常に更新されました',
            'error' => 'アバターの更新に失敗しました',
        ],
    ],
    'security' => [
        'title' => 'セキュリティ',
        'description' => 'パスワードとアカウントのセキュリティ設定を管理します。',
        'password' => [
            'title' => 'パスワードの更新',
            'description' => 'アカウントを安全に保つために、長くランダムなパスワードを使用してください',
            'current' => '現在のパスワード',
            'new' => '新しいパスワード',
            'confirm' => 'パスワードの確認',
            'save' => 'パスワードを保存',
        ],
        'two_factor' => [
            'title' => '二要素認証',
            'description' => '二要素認証の設定を管理します',
            'enabled_msg' => 'ログイン中に、安全でランダムなピンの入力が求められます。このピンは、携帯電話のTOTP対応アプリケーションから取得できます。',
            'disabled_msg' => '二要素認証を有効にすると、ログイン時に安全なピンの入力が求められます。このピンは、携帯電話のTOTP対応アプリケーションから取得できます。',
            'disable_btn' => '2FAを無効にする',
            'enable_btn' => '2FAを有効にする',
            'continue_setup' => '設定を続行',
        ],
    ],
    'appearance' => [
        'title' => '外観',
        'description' => 'インターフェースのテーマを選択します。',
        'light' => 'ライト',
        'dark' => 'ダーク',
        'system' => 'システム設定',
    ],
    'locale' => [
        'title' => '言語',
        'description' => 'UI言語とAIの既定回答言語を選択します。',
        'ui_language' => 'UI言語',
        'answer_language' => '回答言語',
    ],
];
