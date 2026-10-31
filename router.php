<?php

declare(strict_types=1);

/**
 * PHP ビルトインサーバー用ルーター。
 *
 *   php -S 127.0.0.1:8080 -t . router.php
 *
 * - 拡張子なし URL（/login, /timeline, /ajax/postTweet）を対応する .php へ解決
 * - 既存の .php URL もこれまでどおり有効（Cool URIs don't change）
 * - 静的ファイル（css / js / img / uploads）はサーバー本体に配信させる
 * - ライブラリ・設定・データ等の機密パスは 403
 */

$hiwihiPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$hiwihiPath = is_string($hiwihiPath) ? rawurldecode($hiwihiPath) : '/';
if ($hiwihiPath === '' || !str_starts_with($hiwihiPath, '/')) {
    $hiwihiPath = '/';
}

// 明確に拒否するパス（.htaccess が効かないサーバー向けの最低限の防御）
$deniedPrefixes = [
    '/core', '/include', '/util', '/data', '/log', '/session', '/migrations',
    '/config.php', '/router.php', '/.git', '/.idea', '/.env',
];
foreach ($deniedPrefixes as $prefix) {
    if ($hiwihiPath === $prefix || str_starts_with($hiwihiPath, $prefix . '/')
        || str_starts_with($hiwihiPath, $prefix . '.')
    ) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        exit('Forbidden');
    }
}
// ドットファイル・トラバーサル
if (preg_match('#/\.|\.\.|\x00#', $hiwihiPath) === 1) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Forbidden');
}

$hiwihiRoot = __DIR__;
$hiwihiFile = $hiwihiRoot . $hiwihiPath;

// 既存ファイルは原則サーバーに任せるが、配信してよい静的拡張子に限定する。
// .sql / .md / .log / .ini 等のソース・データは Apache の .htaccess 相当としてここで拒否。
if ($hiwihiPath !== '/' && is_file($hiwihiFile)) {
    $hiwihiExt = strtolower((string) pathinfo($hiwihiFile, PATHINFO_EXTENSION));
    $staticAllowed = [
        'css', 'js', 'mjs', 'map', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'svg', 'ico',
        'woff', 'woff2', 'ttf', 'eot', 'otf', 'txt', 'xml', 'webmanifest',
    ];
    if (in_array($hiwihiExt, $staticAllowed, true) || $hiwihiExt === 'php') {
        return false;
    }
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Forbidden');
}

// アプリルート
if ($hiwihiPath === '/' || $hiwihiPath === '/index') {
    require $hiwihiRoot . '/index.php';
    return true;
}

// ディレクトリ直アクセス（一覧は見せない）
if (is_dir($hiwihiFile)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Forbidden');
}

// 拡張子なし → 対応する .php（ルート直下 & ajax 配下）
if (preg_match('#\A/([A-Za-z0-9_]+)\z#', $hiwihiPath, $m) === 1) {
    $candidate = $hiwihiRoot . '/' . $m[1] . '.php';
    if (is_file($candidate)) {
        require $candidate;
        return true;
    }
}
if (preg_match('#\A/ajax/([A-Za-z0-9_]+)\z#', $hiwihiPath, $m) === 1) {
    $candidate = $hiwihiRoot . '/ajax/' . $m[1] . '.php';
    if (is_file($candidate)) {
        require $candidate;
        return true;
    }
}

// 見つからなければアプリの 404 ページ
http_response_code(404);
require $hiwihiRoot . '/404.php';
return true;
