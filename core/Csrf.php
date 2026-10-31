<?php

declare(strict_types=1);

/**
 * CSRF トークン。
 */
final class Csrf
{
    public static function token(): string
    {
        return Session::csrfToken();
    }

    public static function field(): string
    {
        return '<input type="hidden" name="' . e(KEY_TOKEN) . '" value="' . e(self::token()) . '">';
    }

    public static function validate(?string $token = null): bool
    {
        if ($token === null) {
            $posted = $_POST[KEY_TOKEN] ?? null;
            $header = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
            $token = is_string($posted) ? $posted : (is_string($header) ? $header : null);
        }
        if (!is_string($token) || $token === '') {
            return false;
        }
        return hash_equals(self::token(), $token);
    }

    /**
     * 通常リクエストなら 403 ページ、AJAX なら JSON を返して終了する。
     */
    public static function requireValid(): void
    {
        if (self::validate()) {
            return;
        }
        if (isAjaxRequest()) {
            jsonError('セッションの有効期限が切れました。ページを再読み込みしてください。', 419);
        }
        http_response_code(419);
        $errorMessage = 'セッションの有効期限が切れました。ページを再読み込みしてください。';
        require HIWIHI_ROOT . '/404.php';
        exit;
    }
}
