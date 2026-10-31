<?php

declare(strict_types=1);

// 部品ファイルの直接アクセスを拒否（.htaccess が無いサーバーでも成立させる）
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit('Forbidden');
}

/**
 * アプリケーションのブートストラップ。
 * すべての公開ページ・AJAX は最初にこれを読み込む。
 */

if (!defined('HIWIHI_ROOT')) {
    define('HIWIHI_ROOT', dirname(__DIR__));
}

require_once HIWIHI_ROOT . '/config.php';
require_once HIWIHI_ROOT . '/core/Debug.php';
require_once HIWIHI_ROOT . '/core/const.php';
require_once HIWIHI_ROOT . '/core/functions.php';

spl_autoload_register(static function (string $class): void {
    $class = str_replace(['\\', "\0"], ['/', ''], $class);
    $directories = [
        HIWIHI_ROOT . '/core/',
        HIWIHI_ROOT . '/core/db/',
        HIWIHI_ROOT . '/core/db/table/',
        HIWIHI_ROOT . '/util/',
    ];
    foreach ($directories as $directory) {
        $file = $directory . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

require_once HIWIHI_ROOT . '/core/Session.php';
require_once HIWIHI_ROOT . '/core/Csrf.php';
require_once HIWIHI_ROOT . '/core/Auth.php';

ini_set('default_charset', 'UTF-8');
if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    // サーバー技術の隠匿（expose_php=On 環境でも X-Powered-By を送らせない）
    header_remove('X-Powered-By');
    header(
        "Content-Security-Policy: default-src 'self'; "
        . "base-uri 'self'; "
        . "object-src 'none'; "
        . "frame-ancestors 'self'; "
        . "img-src 'self' data: https:; "
        . "style-src 'self' 'unsafe-inline' https://use.fontawesome.com; "
        . "script-src 'self' 'unsafe-inline' https://code.jquery.com https://www.googletagmanager.com https://platform.twitter.com https://cdn.syndication.twimg.com; "
        . "font-src 'self' https://use.fontawesome.com; "
        . "frame-src https://platform.twitter.com https://syndication.twitter.com; "
        . "connect-src 'self' https://www.google-analytics.com https://region1.google-analytics.com https://syndication.twitter.com https://cdn.syndication.twimg.com; "
        . "form-action 'self'"
    );
    if (isHttps()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if ((error_reporting() & $severity) === 0) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(static function (Throwable $exception): void {
    dlog('Unhandled exception', [
        'class' => $exception::class,
        'message' => $exception->getMessage(),
        'file' => $exception->getFile(),
        'line' => $exception->getLine(),
    ]);

    if (isAjaxRequest()) {
        $message = IS_DEBUG ? $exception->getMessage() : 'サーバーエラーが発生しました。';
        jsonError($message, 500);
    }

    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }
    $detail = IS_DEBUG
        ? '<pre>' . e($exception->getMessage() . "\n" . $exception->getFile() . ':' . $exception->getLine()) . '</pre>'
        : '<p>時間をおいて再度お試しください。</p>';
    echo '<!doctype html><html lang="ja"><head><meta charset="UTF-8"><title>500 Internal Server Error</title></head>'
        . '<body><h1>500 Internal Server Error</h1>' . $detail . '</body></html>';
});

register_shutdown_function(static function (): void {
    $error = error_get_last();
    if ($error === null || !in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        return;
    }
    dlog('Fatal error', $error);
});
