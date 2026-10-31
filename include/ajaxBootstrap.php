<?php

declare(strict_types=1);

// 部品ファイルの直接アクセスを拒否（.htaccess が無いサーバーでも成立させる）
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit('Forbidden');
}

require_once __DIR__ . '/importCore.php';

function ajaxRequirePost(): void
{
    if (!isPost()) {
        header('Allow: POST');
        jsonError('POST リクエストのみ受け付けています。', 405);
    }
}

function ajaxRequireLogin(): int
{
    $userID = Auth::id();
    if ($userID <= 0) {
        jsonError('ログインしてください。', 401);
    }
    return $userID;
}

function ajaxRequireCsrf(): void
{
    if (!Csrf::validate()) {
        jsonError('セッションの有効期限が切れました。ページを再読み込みしてください。', 419);
    }
}
