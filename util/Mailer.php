<?php

declare(strict_types=1);

/**
 * メール送信。
 *
 * MAIL_DRIVER=log の場合、mail() を使わず log/mail.log に本文を書き出す。
 * 開発環境でパスワードリセットのリンクを確認するために使う。
 */
final class Mailer
{
    public static function send(string $to, string $subject, string $body): bool
    {
        if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            dlog('Mailer: invalid address', $to);
            return false;
        }

        $subject = str_replace(["\r", "\n"], '', $subject);
        $from = str_replace(["\r", "\n"], '', MAIL_FROM);
        $fromName = str_replace(["\r", "\n"], '', MAIL_FROM_NAME);

        if (MAIL_DRIVER === 'log') {
            return self::writeLog($to, $subject, $body);
        }

        $encodedSubject = function_exists('mb_encode_mimeheader')
            ? mb_encode_mimeheader($subject, 'UTF-8')
            : '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $encodedFromName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';

        $headers = [
            'From: ' . $encodedFromName . ' <' . $from . '>',
            'Reply-To: ' . $from,
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
            'X-Mailer: PHP/' . PHP_VERSION,
        ];

        $result = @mail(
            $to,
            $encodedSubject,
            $body,
            implode("\r\n", $headers)
        );
        if (!$result) {
            dlog('Mailer: mail() failed', ['to' => $to, 'subject' => $subject]);
        }
        return $result;
    }

    public static function sendPasswordReset(string $to, string $resetUrl): bool
    {
        $subject = '[' . APP_NAME . '] パスワード再設定のご案内';
        $body = implode("\n", [
            'パスワード再設定のリクエストを受け付けました。',
            '',
            '以下のURLから30分以内に新しいパスワードを設定してください。',
            $resetUrl,
            '',
            'このメールに心当たりがない場合は、破棄してください。',
            'パスワードは変更されません。',
            '',
            '---',
            APP_NAME,
        ]);
        return self::send($to, $subject, $body);
    }

    private static function writeLog(string $to, string $subject, string $body): bool
    {
        $logDir = HIWIHI_ROOT . '/log';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0775, true);
        }
        $line = '[' . date('Y-m-d H:i:s') . '] To: ' . $to . "\n"
            . 'Subject: ' . $subject . "\n"
            . $body . "\n"
            . str_repeat('-', 60) . "\n";
        $result = @file_put_contents($logDir . '/mail.log', $line, FILE_APPEND | LOCK_EX);
        return $result !== false;
    }
}
