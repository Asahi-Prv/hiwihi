<?php

declare(strict_types=1);

// 部品ファイルの直接アクセスを拒否（.htaccess が無いサーバーでも成立させる）
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit('Forbidden');
}

/* ログイン済みならタイムラインへ */
require_once __DIR__ . '/importCore.php';

if (Auth::check()) {
    redirect('timeline.php');
}
