<?php

declare(strict_types=1);

/**
 * 汎用ヘルパー。
 */

/**
 * HTML エスケープ。
 */
function e(mixed $value): string
{
    if (is_array($value) || is_object($value)) {
        return '';
    }
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * 後方互換エイリアス。
 */
function sanitize(mixed $str): string
{
    return e($str);
}

/**
 * mbstring が無い環境でも動く文字数カウント。
 */
function textLength(string $value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }
    $count = preg_match_all('/./us', $value, $matches);
    return $count === false ? 0 : $count;
}

/**
 * 正しい UTF-8 かどうか。
 */
function isValidUtf8(string $value): bool
{
    return preg_match('//u', $value) === 1;
}

/**
 * 制御文字（改行・タブを除く）を含むか。
 */
function hasDisallowedControlChars(string $value): bool
{
    return preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $value) === 1;
}

function isPost(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function isAjaxRequest(): bool
{
    if (strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest') {
        return true;
    }
    if (str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json')) {
        return true;
    }
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    return str_contains($script, '/ajax/');
}

/**
 * ローカル開発環境からのアクセスか。
 */
function isLocalRequest(): bool
{
    $address = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    return in_array($address, ['127.0.0.1', '::1'], true);
}

function isHttps(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    return (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';
}

/**
 * アプリのベースURL（末尾スラッシュなし）。
 */
function baseUrl(): string
{
    if (APP_URL !== '') {
        return APP_URL;
    }
    if (PHP_SAPI === 'cli' && ($_SERVER['SCRIPT_NAME'] ?? '') === '') {
        return 'http://localhost';
    }

    $scheme = isHttps() ? 'https' : 'http';
    $host = strtolower(trim((string) ($_SERVER['HTTP_HOST'] ?? 'localhost')));
    // Host ヘッダー由来の値をそのまま URL に埋め込まない
    if (preg_match('/\A(?:[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?|\[[0-9a-f:]+\])(?::\d{1,5})?\z/', $host) !== 1) {
        $host = 'localhost';
    }
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    // ajax 配下はアプリルートの直下 1 階層
    $base = preg_replace('#/(?:ajax|include)/[^/]+$#', '', $script) ?? '';
    // 拡張子なし運用では SCRIPT_NAME がページ名そのもの（例: /login）になる。
    // 末尾セグメントが既知ページ名ならアプリルートとして剥がす。
    $base = rtrim($base, '/');
    if ($base !== '') {
        $lastSegment = basename($base);
        $knownPages = [
            PAGE_ABOUT, PAGE_LOGIN, PAGE_LOGOUT, PAGE_TIMELINE, PAGE_TWEET, PAGE_USER,
            PAGE_SIGNUP, PAGE_PASS_REMINDER, PAGE_RESET_PASSWORD, PAGE_SETTINGS,
            'index', 'debugLogin', 'guestLogin', '404',
        ];
        if (str_ends_with(strtolower($lastSegment), '.php') || in_array($lastSegment, $knownPages, true)) {
            $base = preg_replace('#/[^/]+$#', '', $base) ?? '';
        }
    }

    return $scheme . '://' . $host . $base;
}

function redirect(string $url, int $status = 302): never
{
    $url = str_replace(["\r", "\n"], '', $url);
    // Cool URIs: 内部リダイレクトは拡張子なし URL を使う（.php が混入した場合は除去）
    $url = preg_replace('/\.php(?=\z|\?|#)/', '', $url) ?? $url;
    if (!headers_sent()) {
        header('Location: ' . $url, true, $status);
    }
    exit;
}

/**
 * @param array<string,mixed> $payload
 */
function jsonResponse(array $payload, int $status = 200): never
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

/**
 * @param array<string,mixed> $extra
 */
function jsonError(string $message, int $status = 400, array $extra = []): never
{
    jsonResponse(['ok' => false, 'message' => $message] + $extra, $status);
}

/**
 * 配列・オブジェクトを除いた POST 値。
 */
function getPOST(string $key = '', mixed $default = null): mixed
{
    if (!array_key_exists($key, $_POST) || is_array($_POST[$key])) {
        return $default;
    }
    return (string) $_POST[$key];
}

function postString(string $key, string $default = ''): string
{
    $value = getPOST($key, $default);
    return is_string($value) ? $value : $default;
}

function getPOSTInt(string $key, int $default = 0): int
{
    $value = getPOST($key);
    if (!is_string($value) || !preg_match('/\A-?\d+\z/', $value)) {
        return $default;
    }
    return (int) $value;
}

/**
 * 配列・オブジェクトを除いた GET 値。
 */
function getGET(string $key = '', mixed $default = null): mixed
{
    if (!array_key_exists($key, $_GET) || is_array($_GET[$key])) {
        return $default;
    }
    return (string) $_GET[$key];
}

function getGETString(string $key, string $default = ''): string
{
    $value = getGET($key, $default);
    return is_string($value) ? $value : $default;
}

function getGETInt(string $key, int $default = 0): int
{
    $value = getGET($key);
    if (!is_string($value) || !preg_match('/\A-?\d+\z/', $value)) {
        return $default;
    }
    return (int) $value;
}

function getSERVER(string $key = '', mixed $default = null): mixed
{
    return array_key_exists($key, $_SERVER) ? $_SERVER[$key] : $default;
}

function getArrayKey(array $array, string|int $key, mixed $default = null): mixed
{
    return array_key_exists($key, $array) ? $array[$key] : $default;
}

function isPage(string $pageName): bool
{
    if (empty($_GET)) {
        $path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        return is_string($path) && basename($path) === $pageName;
    }
    return getGETString('p') === $pageName;
}

/**
 * ヘッダーのリンク出力用（拡張子なし URL）。
 */
function echoHeaderLink(string $pageKey, string $linkText): void
{
    echo '<a href="' . e($pageKey) . '">' . e($linkText) . '</a>';
}

function echoPost(string $key = ''): void
{
    echo e(getPOST($key, ''));
}

function echoErrMsg(mixed $message): void
{
    if (is_string($message) && $message !== '') {
        echo '<span class="errmsg">' . e($message) . '</span>';
    }
}

/**
 * Validator のエラー配列を表示する。
 *
 * @param array<string,list<string>> $errors
 */
function echoFieldErrors(array $errors, string $key): void
{
    foreach ($errors[$key] ?? [] as $message) {
        echo '<span class="errmsg">' . e($message) . '</span>';
    }
}

function formatDateTime(?string $value): string
{
    if ($value === null || $value === '') {
        return '';
    }
    try {
        return (new DateTimeImmutable($value))->format('Y-m-d H:i');
    } catch (Exception) {
        return '';
    }
}

/**
 * 現在のページがユーザーページかどうか（後方互換）。
 * セキュリティ上の判断には使わないこと。
 */
function isUserPage(): bool
{
    $self = str_replace('\\', '/', (string) ($_SERVER['PHP_SELF'] ?? ''));
    if (str_ends_with($self, '/user.php')) {
        return true;
    }
    $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
    return str_contains($referer, 'user.php');
}

/**
 * 404 ページを表示して終了する。
 */
function abort404(string $message = ''): never
{
    http_response_code(404);
    $notFoundMessage = $message;
    require HIWIHI_ROOT . '/404.php';
    exit;
}
