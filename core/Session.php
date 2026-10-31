<?php

declare(strict_types=1);

/**
 * セッション管理。
 *
 * - ログイン時のみ session_regenerate_id() する（毎リクエストの再生成をやめる）
 * - HttpOnly / SameSite=Lax / HTTPS 時は Secure
 * - ログイン期限はスライディング方式
 */
final class Session
{
    public const string LOGIN_USER_ID = 'login_user_id';
    public const string LOGIN_TIMESTAMP = 'login_timestamp';
    public const string LOGIN_LIMIT = 'login_limit';
    public const string LOGIN_DURATION = 'login_duration';
    public const string CSRF_TOKEN = 'csrf_token';
    public const string FLASHES = 'flashes';

    public const int LOGIN_DURATION_LONG = 60 * 60 * 24 * 30; // 30日
    public const int LOGIN_DURATION_SHORT = 60 * 60;          // 1時間
    public const int LOGIN_DURATION_GUEST = 60 * 60 * 24;     // 1日

    private static bool $started = false;

    public static function start(): void
    {
        if (self::$started && session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            self::$started = true;
            return;
        }

        $savePath = HIWIHI_ROOT . '/session';
        if (!is_dir($savePath)) {
            @mkdir($savePath, 0700, true);
        }
        if (!headers_sent() && is_dir($savePath) && is_writable($savePath)) {
            session_save_path($savePath);
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', (string) self::LOGIN_DURATION_LONG);
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');

        session_name(SESSION_NAME);
        if (!headers_sent()) {
            session_set_cookie_params([
                'lifetime' => self::LOGIN_DURATION_LONG,
                'path' => '/',
                'domain' => '',
                'secure' => isHttps(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        if (!session_start()) {
            throw new RuntimeException('セッションを開始できませんでした。');
        }
        self::$started = true;

        if (!isset($_SESSION[self::CSRF_TOKEN]) || !is_string($_SESSION[self::CSRF_TOKEN])) {
            $_SESSION[self::CSRF_TOKEN] = bin2hex(random_bytes(32));
        }
    }

    public static function regenerateId(): void
    {
        self::start();
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function setLoginUserID(int $userID, int $duration = self::LOGIN_DURATION_LONG): void
    {
        self::start();
        self::regenerateId();
        $_SESSION[self::LOGIN_USER_ID] = $userID;
        $_SESSION[self::LOGIN_TIMESTAMP] = time();
        $_SESSION[self::LOGIN_DURATION] = $duration;
        $_SESSION[self::LOGIN_LIMIT] = time() + $duration;
        self::regenerateCsrfToken();
    }

    public static function getLoginUserID(): int
    {
        self::start();
        $value = $_SESSION[self::LOGIN_USER_ID] ?? null;
        return is_int($value) ? $value : -1;
    }

    public static function isLogin(): bool
    {
        self::start();

        $userID = self::getLoginUserID();
        if ($userID <= 0) {
            return false;
        }

        $limit = $_SESSION[self::LOGIN_LIMIT] ?? null;
        if (!is_int($limit) || $limit <= 0 || time() > $limit) {
            self::clearLoginKeys();
            return false;
        }

        // スライディング期限（ゲストはゲスト用の期限を維持する）
        $duration = $_SESSION[self::LOGIN_DURATION] ?? self::LOGIN_DURATION_LONG;
        if (!is_int($duration) || $duration <= 0) {
            $duration = self::LOGIN_DURATION_LONG;
        }
        $_SESSION[self::LOGIN_TIMESTAMP] = time();
        $_SESSION[self::LOGIN_LIMIT] = time() + $duration;

        return true;
    }

    public static function clearLoginKeys(): void
    {
        unset(
            $_SESSION[self::LOGIN_USER_ID],
            $_SESSION[self::LOGIN_TIMESTAMP],
            $_SESSION[self::LOGIN_LIMIT],
            $_SESSION[self::LOGIN_DURATION]
        );
    }

    public static function logout(): void
    {
        self::start();
        $_SESSION = [];

        if (ini_get('session.use_cookies') !== '0') {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => (bool) $params['secure'],
                'httponly' => (bool) $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        self::$started = false;
    }

    public static function csrfToken(): string
    {
        self::start();
        $token = $_SESSION[self::CSRF_TOKEN] ?? null;
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $_SESSION[self::CSRF_TOKEN] = $token;
        }
        return $token;
    }

    public static function regenerateCsrfToken(): string
    {
        self::start();
        $token = bin2hex(random_bytes(32));
        $_SESSION[self::CSRF_TOKEN] = $token;
        return $token;
    }

    public static function flash(string $type, string $message): void
    {
        self::start();
        $_SESSION[self::FLASHES][] = ['type' => $type, 'message' => $message];
    }

    /**
     * @return list<array{type:string,message:string}>
     */
    public static function pullFlashes(): array
    {
        self::start();
        $flashes = $_SESSION[self::FLASHES] ?? [];
        unset($_SESSION[self::FLASHES]);
        if (!is_array($flashes)) {
            return [];
        }

        $result = [];
        foreach ($flashes as $flash) {
            if (is_array($flash) && isset($flash['type'], $flash['message'])) {
                $result[] = [
                    'type' => (string) $flash['type'],
                    'message' => (string) $flash['message'],
                ];
            }
        }
        return $result;
    }
}
