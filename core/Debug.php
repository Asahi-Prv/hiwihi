<?php

declare(strict_types=1);

/**
 * デバッグ / ログ出力。
 *
 * 本番（APP_DEBUG=false）では画面にエラーを表示しない。
 */

error_reporting(E_ALL);
ini_set('display_errors', IS_DEBUG ? '1' : '0');
ini_set('display_startup_errors', IS_DEBUG ? '1' : '0');
ini_set('log_errors', '1');

$hiwihiLogDir = HIWIHI_ROOT . '/log';
if (!is_dir($hiwihiLogDir)) {
    @mkdir($hiwihiLogDir, 0775, true);
}
if (is_dir($hiwihiLogDir) && is_writable($hiwihiLogDir)) {
    ini_set('error_log', $hiwihiLogDir . '/' . date('Y-m-d') . '.log');
}
unset($hiwihiLogDir);

/**
 * パスワード・トークンなどの機密値をログに出さないための再帰的マスク。
 */
function debug_redact(mixed $value, int $depth = 0): mixed
{
    if ($depth > 8) {
        return '[depth-limit]';
    }
    if (is_array($value)) {
        $result = [];
        foreach ($value as $key => $item) {
            $keyString = is_string($key) ? strtolower($key) : (string) $key;
            if (preg_match('/(pass|token|secret|authorization|cookie|csrf|session)/i', $keyString) === 1) {
                $result[$key] = '[REDACTED]';
                continue;
            }
            $result[$key] = debug_redact($item, $depth + 1);
        }
        return $result;
    }
    if (is_object($value)) {
        return $value::class;
    }
    if (is_string($value)) {
        // 文字列中に紛れたトークンも過度に長い場合は切り詰める
        return strlen($value) > 2000 ? substr($value, 0, 2000) . '…' : $value;
    }
    return $value;
}

/**
 * ログ出力。APP_LOG / APP_DEBUG が無効なら何もしない。
 */
function dlog(string $message = '', mixed $data = null): void
{
    if (!IS_LOGGING && !IS_DEBUG) {
        return;
    }
    if ($message === '' && $data === null) {
        return;
    }

    $line = $message;
    if ($data !== null) {
        $line .= ' ' . print_r(debug_redact($data), true);
    }
    error_log($line);
}

/**
 * デバッグ用 var_dump。本番では出力しない。
 */
function dump(mixed $value): void
{
    if (!IS_DEBUG) {
        return;
    }
    echo '<pre class="debugDump">'
        . htmlspecialchars(print_r(debug_redact($value), true), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
        . '</pre>';
}
