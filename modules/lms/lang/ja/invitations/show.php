<?php

return [
    'head' => 'クラス招待',
    'brand' => 'Japanese Study',
    'badge' => 'クラス招待',
    'title' => [
        'pending' => ':classroom に参加',
        'accepted' => '招待は承認済みです',
        'expired' => '招待の有効期限が切れました',
        'revoked' => '招待は取り消されました',
        'invalid' => '招待を利用できません',
    ],
    'description' => [
        'pending' => 'クラス情報を確認し、招待を受け取ったメールアドレスで承認してください。',
        'accepted' => 'この招待はすでに承認されています。',
        'expired' => '教師または学校管理者に新しい招待を依頼してください。',
        'revoked' => 'この招待はクラス管理者によって取り消されました。',
        'invalid' => '招待リンクが無効、または存在しません。',
    ],
    'labels' => ['classroom' => 'クラス', 'code' => 'コード', 'email' => '招待メール', 'position' => '役割', 'expires' => '有効期限'],
    'actions' => ['accept' => '招待を承認', 'register' => 'アカウント作成して参加', 'sign_in' => '既にアカウントがあります', 'switch_account' => '招待メールでサインイン', 'student_home' => '学習者ホームへ'],
    'account_mismatch' => [
        'title' => '別のメールでサインインしています',
        'description' => '現在のアカウントは :current ですが、この招待は :invited に送信されています。招待を承認するにはアカウントを切り替えてください。',
    ],
    'classroom_unavailable' => [
        'title' => 'クラスはまだ学習者に公開されていません',
        'description' => 'この招待はクラスが有効化された後にのみ承認できます。教師またはクラス管理者に連絡してください。',
    ],
    'errors' => ['title' => '招待を承認できません'],
    'values' => ['empty' => '-'],
];
