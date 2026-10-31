<?php

declare(strict_types=1);

/**
 * password_reset テーブル。
 *
 * 生のトークンは DB に保存せず、SHA-256 ハッシュのみ保存する。
 */
final class PasswordResetTable
{
    /**
     * トークンを発行し、生のトークンを返す。
     */
    public static function create(int $userID): string
    {
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        $pdow = DBConnector::getPdow();

        // 同じユーザーの未使用トークンは無効化
        $pdow->query(
            'UPDATE password_reset SET used_at = NOW() WHERE user_id = :user_id AND used_at IS NULL',
            [':user_id' => $userID]
        );

        // 期限切れを掃除
        $pdow->query('DELETE FROM password_reset WHERE expires_at < NOW()');

        $pdow->insert('password_reset', [
            'user_id' => $userID,
            'token_hash' => $hash,
            'expires_at' => date('Y-m-d H:i:s', time() + PASSWORD_RESET_LIFETIME),
        ]);

        return $token;
    }

    /**
     * @return array{id:int,user_id:int}|null
     */
    public static function findValid(string $token): ?array
    {
        if ($token === '' || preg_match('/\A[a-f0-9]{64}\z/', $token) !== 1) {
            return null;
        }
        $row = DBConnector::getPdow()->fetch(
            'SELECT pr.id, pr.user_id FROM password_reset pr
             INNER JOIN `user` u ON u.id = pr.user_id AND u.delete_flag = 0
             WHERE pr.token_hash = :token_hash AND pr.used_at IS NULL AND pr.expires_at > NOW()
             LIMIT 1',
            [':token_hash' => hash('sha256', $token)]
        );
        if ($row === null) {
            return null;
        }
        return ['id' => (int) $row['id'], 'user_id' => (int) $row['user_id']];
    }

    /**
     * トークンを消費してユーザーIDを返す。無効なら null。
     */
    public static function consume(string $token): ?int
    {
        if ($token === '' || preg_match('/\A[a-f0-9]{64}\z/', $token) !== 1) {
            return null;
        }
        $hash = hash('sha256', $token);
        $pdow = DBConnector::getPdow();

        $updated = $pdow->query(
            'UPDATE password_reset SET used_at = NOW()
             WHERE token_hash = :token_hash AND used_at IS NULL AND expires_at > NOW()',
            [':token_hash' => $hash]
        )->rowCount();

        if ($updated === 0) {
            return null;
        }

        $row = $pdow->fetch(
            'SELECT user_id FROM password_reset WHERE token_hash = :token_hash LIMIT 1',
            [':token_hash' => $hash]
        );
        return $row === null ? null : (int) $row['user_id'];
    }
}
