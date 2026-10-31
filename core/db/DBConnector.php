<?php

declare(strict_types=1);

/**
 * hiwihi 専用の DB コネクタ。
 */
final class DBConnector
{
    private static ?PDOWrapper $pdow = null;

    public static function getPdow(): PDOWrapper
    {
        return self::$pdow ??= self::createPdow();
    }

    public static function setPdow(?PDOWrapper $pdow = null): void
    {
        self::$pdow = $pdow;
    }

    private static function createPdow(): PDOWrapper
    {
        if (DB_TYPE !== 'mysql') {
            throw new RuntimeException('未対応のデータベース種別です。');
        }

        $dsn = sprintf(
            'mysql:dbname=%s;host=%s;port=%d;charset=%s',
            DB_NAME,
            DB_HOST,
            DB_PORT,
            DB_CHARSET
        );

        try {
            $pdow = new PDOWrapper($dsn, DB_USERNAME, DB_PASSWORD);
            // PHP のタイムゾーンと DB の NOW() / CURRENT_TIMESTAMP を一致させる
            $pdow->pdo()->exec('SET time_zone = ' . $pdow->pdo()->quote(date('P')));
            return $pdow;
        } catch (PDOException $exception) {
            dlog('DB connection failed', $exception->getMessage());
            throw new RuntimeException('データベースに接続できませんでした。', 0, $exception);
        }
    }
}
