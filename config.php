<?php

declare(strict_types=1);

// 部品ファイルの直接アクセスを拒否（.htaccess が無いサーバーでも成立させる）
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit('Forbidden');
}

/**
 * アプリケーション設定。
 *
 * 本番環境では .env もしくはサーバーの環境変数で上書きしてください。
 * .env.example をコピーして .env を作成するとローカル開発が楽になります。
 */

if (!defined('HIWIHI_ROOT')) {
    define('HIWIHI_ROOT', __DIR__);
}

// ---------------------------------------------------------------------------
// .env ローダー（外部ライブラリを使わない最小実装）
// ---------------------------------------------------------------------------
$hiwihiEnvFile = HIWIHI_ROOT . '/.env';
if (is_readable($hiwihiEnvFile)) {
    $lines = file($hiwihiEnvFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        [$key, $value] = array_pad(explode('=', $line, 2), 2, '');
        $key = trim($key);
        $value = trim($value);
        if ($key === '') {
            continue;
        }
        if (
            strlen($value) >= 2
            && (($value[0] === '"' && $value[-1] === '"') || ($value[0] === "'" && $value[-1] === "'"))
        ) {
            $value = substr($value, 1, -1);
        }
        if (getenv($key) === false) {
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
        }
    }
}

if (!function_exists('env')) {
    function env(string $key, ?string $default = null): ?string
    {
        $value = getenv($key);
        if ($value !== false) {
            return $value;
        }
        if (array_key_exists($key, $_ENV)) {
            return (string) $_ENV[$key];
        }
        if (array_key_exists($key, $_SERVER)) {
            return (string) $_SERVER[$key];
        }
        return $default;
    }
}

if (!function_exists('env_bool')) {
    function env_bool(string $key, bool $default = false): bool
    {
        $value = env($key);
        if ($value === null || $value === '') {
            return $default;
        }
        return filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? $default;
    }
}

if (!function_exists('env_int')) {
    function env_int(string $key, int $default): int
    {
        $value = env($key);
        if ($value === null || $value === '' || !is_numeric($value)) {
            return $default;
        }
        return (int) $value;
    }
}

date_default_timezone_set(env('APP_TIMEZONE', 'Asia/Tokyo') ?? 'Asia/Tokyo');

// ---------------------------------------------------------------------------
// アプリケーション
// ---------------------------------------------------------------------------
define('APP_NAME', env('APP_NAME', 'ﾋｳｨｯﾋﾋｰ') ?? 'ﾋｳｨｯﾋﾋｰ');
define('APP_DEBUG', env_bool('APP_DEBUG', false));
define('APP_LOG', env_bool('APP_LOG', APP_DEBUG));
define('APP_URL', rtrim((string) env('APP_URL', ''), '/'));

// 後方互換のためのエイリアス
define('IS_DEBUG', APP_DEBUG);
define('IS_LOGGING', APP_LOG);

// ---------------------------------------------------------------------------
// データベース
// ---------------------------------------------------------------------------
define('DB_TYPE', env('DB_TYPE', 'mysql') ?? 'mysql');
define('DB_NAME', env('DB_NAME', 'hiwihi') ?? 'hiwihi');
define('DB_HOST', env('DB_HOST', 'localhost') ?? 'localhost');
define('DB_PORT', env_int('DB_PORT', 3306));
define('DB_USERNAME', env('DB_USERNAME', 'root') ?? 'root');
define('DB_PASSWORD', env('DB_PASSWORD', '') ?? '');
define('DB_CHARSET', 'utf8mb4');

// ---------------------------------------------------------------------------
// セッション / セキュリティ
// ---------------------------------------------------------------------------
define('SESSION_NAME', 'hiwihi_session');
define('SESSION_LIFETIME', 60 * 60 * 24 * 30); // 30日
define('SESSION_GUEST_LIFETIME', 60 * 60 * 24); // ゲストは1日
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCK_SECONDS', 15 * 60);
// セッションを張り替えての総当たり対策（Cookie を消しても効くファイル版）
define('LOGIN_ACCOUNT_MAX_ATTEMPTS', 5);
define('LOGIN_IP_MAX_ATTEMPTS', 30);
define('PASSWORD_RESET_IP_MAX_ATTEMPTS', 10);
define('SETTINGS_PASSWORD_IP_MAX_ATTEMPTS', 20);
define('SIGNUP_IP_MAX_ATTEMPTS', 5); // 1時間あたりの新規登録（IP単位）
define('PASSWORD_RESET_LIFETIME', 30 * 60); // 30分
define('PASSWORD_MIN_LENGTH', 8);
define('PASSWORD_MAX_LENGTH', 72); // bcrypt の上限

// ---------------------------------------------------------------------------
// アップロード
// ---------------------------------------------------------------------------
define('UPLOAD_DIR', HIWIHI_ROOT . '/uploads');
define('UPLOAD_URL', 'uploads');
define('UPLOAD_MAX_BYTES', 5 * 1024 * 1024); // 5MB
const UPLOAD_ALLOWED_MIME = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/gif' => 'gif',
    'image/webp' => 'webp',
];

// ---------------------------------------------------------------------------
// 入力制限
// ---------------------------------------------------------------------------
define('TWEET_MAX_LENGTH', 140);
define('NAME_MAX_LENGTH', 50);
define('BIO_MAX_LENGTH', 160);
define('CHAR_ID_MIN_LENGTH', 3);
define('CHAR_ID_MAX_LENGTH', 20);
define('EMAIL_MAX_LENGTH', 254);

// ---------------------------------------------------------------------------
// メール
// ---------------------------------------------------------------------------
define('MAIL_DRIVER', env('MAIL_DRIVER', APP_DEBUG ? 'log' : 'mail') ?? 'mail');
define('MAIL_FROM', env('MAIL_FROM', 'no-reply@hiwihi.local') ?? 'no-reply@hiwihi.local');
define('MAIL_FROM_NAME', env('MAIL_FROM_NAME', APP_NAME) ?? APP_NAME);

// ---------------------------------------------------------------------------
// デバッグ
// ---------------------------------------------------------------------------
define('ALLOW_DEBUG_LOGIN', env_bool('ALLOW_DEBUG_LOGIN', false));
define('GA_MEASUREMENT_ID', (string) env('GA_MEASUREMENT_ID', ''));

unset($hiwihiEnvFile, $lines, $line, $key, $value);
