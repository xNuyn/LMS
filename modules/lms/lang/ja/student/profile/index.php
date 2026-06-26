<?php

return [
    'head_title' => 'プロファイル設定',
    'title' => 'プロファイル設定',
    'description' => 'プロファイル情報とアバターを管理する',

    'photo' => [
        'title' => 'プロフィール写真',
        'description' => '新しいアバターをアップロード (JPG、PNG、WEBP、最大 2MB)',
        'uploading' => 'アップロード中...',
        'upload_btn' => 'アバターをアップロード',
        'success' => 'アバターが正常に更新されました',
    ],

    'info' => [
        'name' => '名前',
        'email' => 'メールアドレス',
    ],

    'password' => [
        'title' => 'パスワードの更新',
        'description' => 'アカウントを安全に保つために、長くてランダムなパスワードを使用していることを確認してください',
        'current' => '現在のパスワード',
        'new' => '新しいパスワード',
        'confirm' => 'パスワードを確認',
        'save' => 'パスワードを保存',
    ],

    'two_factor' => [
        'title' => '二要素認証',
        'description' => '二要素認証の設定を管理する',
        'enabled_msg' => 'ログイン中に安全でランダムなPINが求められます。これは、スマートフォンのTOTP対応アプリケーションから取得できます。',
        'disabled_msg' => '二要素認証を有効にすると、ログイン中に安全なPINが求められます。このPINは、スマートフォンのTOTP対応アプリケーションから取得できます。',
        'disable_btn' => '2FAを無効にする',
        'enable_btn' => '2FAを有効にする',
        'continue_setup' => '設定を続行',
    ],
];
