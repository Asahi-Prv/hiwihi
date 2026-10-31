<?php

declare(strict_types=1);

/**
 * user テーブル。
 */
final class UserTable
{
    public const string DEFAULT_AVATAR_150 = 'img/avatar_default_150x.png';
    public const string DEFAULT_AVATAR_50 = 'img/avatar_default_50x.png';
    public const string PUBLIC_COLUMNS = 'id, char_id, name, bio, icon, regist_time, edit_time';

    public static function create(string $charId, ?string $email, string $password): int
    {
        $now = date('Y-m-d H:i:s');
        $email = $email === null || trim($email) === '' ? null : trim($email);

        try {
            return DBConnector::getPdow()->insert('user', [
                'char_id' => $charId,
                'email' => $email,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'name' => $charId,
                'bio' => '',
                'regist_time' => $now,
                'edit_time' => $now,
            ]);
        } catch (PDOException $exception) {
            dlog('UserTable::create failed', $exception->getMessage());
            throw new DomainException('ユーザーを登録できませんでした。時間をおいて再度お試しください。', 0, $exception);
        }
    }

    /**
     * @return array<string,mixed>|null
     */
    public static function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        return DBConnector::getPdow()->fetch(
            'SELECT * FROM `user` WHERE id = :id AND delete_flag = 0 LIMIT 1',
            [':id' => $id]
        );
    }

    /**
     * 画面表示用（email / password を含まない）。
     *
     * @return array<string,mixed>|null
     */
    public static function findPublic(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        return DBConnector::getPdow()->fetch(
            'SELECT ' . self::PUBLIC_COLUMNS . ' FROM `user` WHERE id = :id AND delete_flag = 0 LIMIT 1',
            [':id' => $id]
        );
    }

    /**
     * @return array<string,mixed>|null
     */
    public static function findByCharId(string $charId): ?array
    {
        if ($charId === '') {
            return null;
        }
        return DBConnector::getPdow()->fetch(
            'SELECT ' . self::PUBLIC_COLUMNS . ' FROM `user` WHERE char_id = :char_id AND delete_flag = 0 LIMIT 1',
            [':char_id' => $charId]
        );
    }

    /**
     * @return array<string,mixed>|null
     */
    public static function findByEmail(string $email): ?array
    {
        if ($email === '') {
            return null;
        }
        return DBConnector::getPdow()->fetch(
            'SELECT ' . self::PUBLIC_COLUMNS . ' FROM `user` WHERE email = :email AND delete_flag = 0 LIMIT 1',
            [':email' => $email]
        );
    }

    /**
     * ログイン用。password を含む。
     *
     * @return array<string,mixed>|null
     */
    public static function findByLoginId(string $loginID): ?array
    {
        if ($loginID === '') {
            return null;
        }
        return DBConnector::getPdow()->fetch(
            'SELECT id, password FROM `user`
             WHERE (email = :email OR char_id = :char_id) AND delete_flag = 0
             LIMIT 1',
            [':email' => $loginID, ':char_id' => $loginID]
        );
    }

    public static function existsCharId(string $charId): bool
    {
        if ($charId === '') {
            return false;
        }
        $result = DBConnector::getPdow()->fetchColumn(
            'SELECT 1 FROM `user` WHERE char_id = :char_id AND delete_flag = 0 LIMIT 1',
            [':char_id' => $charId]
        );
        return $result !== false;
    }

    public static function existsEmail(string $email): bool
    {
        if ($email === '') {
            return false;
        }
        $result = DBConnector::getPdow()->fetchColumn(
            'SELECT 1 FROM `user` WHERE email = :email AND delete_flag = 0 LIMIT 1',
            [':email' => $email]
        );
        return $result !== false;
    }

    public static function updateProfile(int $id, string $name, string $bio): void
    {
        DBConnector::getPdow()->update('user', [
            'name' => $name,
            'bio' => $bio,
            'edit_time' => date('Y-m-d H:i:s'),
        ], $id);
    }

    public static function updatePassword(int $id, #[\SensitiveParameter] string $password): void
    {
        self::updatePasswordHash($id, password_hash($password, PASSWORD_DEFAULT));
    }

    public static function updatePasswordHash(int $id, string $passwordHash): void
    {
        DBConnector::getPdow()->update('user', [
            'password' => $passwordHash,
            'edit_time' => date('Y-m-d H:i:s'),
        ], $id);
    }

    public static function updateIcon(int $id, string $filename): void
    {
        DBConnector::getPdow()->update('user', [
            'icon' => $filename,
            'edit_time' => date('Y-m-d H:i:s'),
        ], $id);
    }

    /**
     * @param array<string,mixed>|null $user
     */
    public static function iconUrl(?array $user, bool $large = true): string
    {
        $default = $large ? self::DEFAULT_AVATAR_150 : self::DEFAULT_AVATAR_50;
        $icon = isset($user['icon']) && is_string($user['icon']) ? $user['icon'] : '';
        if ($icon === '') {
            return $default;
        }
        if (preg_match('/\A[a-f0-9]{32,64}\.(?:jpg|jpeg|png|gif|webp)\z/i', $icon) !== 1) {
            return $default;
        }
        if (!is_file(UPLOAD_DIR . '/' . $icon)) {
            return $default;
        }
        return UPLOAD_URL . '/' . $icon;
    }

    public static function displayName(?array $user): string
    {
        $name = isset($user['name']) && is_string($user['name']) ? trim($user['name']) : '';
        return $name === '' ? '(名無し)' : $name;
    }

    public static function charId(?array $user): string
    {
        return isset($user['char_id']) && is_string($user['char_id']) ? $user['char_id'] : '';
    }

    /**
     * デバッグ用。email を含むため本番では使わない。
     *
     * @return list<array<string,mixed>>
     */
    public static function all(int $limit = 100): array
    {
        $limit = max(1, min(100, $limit));
        return DBConnector::getPdow()->fetchAll(
            'SELECT id, char_id, name, email FROM `user` WHERE delete_flag = 0 ORDER BY id ASC LIMIT ' . $limit
        );
    }
}
