<?php

declare(strict_types=1);

/**
 * 認証。
 */
final class Auth
{
    /** タイミング攻撃対策用のダミーハッシュ */
    private const string DUMMY_HASH = '$2y$12$P9YghTzsbX.9m7Olu9/F5u5cbmgEljVaczFfKuCZNzYmzTY.ruwWS';

    /** @var array<string,mixed>|null */
    private static ?array $cachedUser = null;

    public static function login(string $loginID, #[\SensitiveParameter] string $password): bool
    {
        $loginID = trim($loginID);
        if ($loginID === '' || $password === '') {
            return false;
        }

        $user = UserTable::findByLoginId($loginID);
        if ($user === null) {
            // ユーザーが存在しない場合も同程度の時間をかける
            password_verify($password, self::DUMMY_HASH);
            return false;
        }

        $storedHash = (string) ($user['password'] ?? '');
        $verified = false;

        if ($storedHash !== '' && password_verify($password, $storedHash)) {
            $verified = true;
            if (password_needs_rehash($storedHash, PASSWORD_DEFAULT)) {
                UserTable::updatePasswordHash((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
            }
        } elseif (preg_match('/\A[a-f0-9]{32}\z/i', $storedHash) === 1
            && hash_equals(strtolower($storedHash), md5($password))
        ) {
            // 旧バージョン（MD5）からの移行。ログイン成功時に bcrypt へ置き換える。
            $verified = true;
            UserTable::updatePasswordHash((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
        }

        if (!$verified) {
            return false;
        }

        Session::setLoginUserID((int) $user['id']);
        self::$cachedUser = UserTable::findPublic((int) $user['id']);
        return true;
    }

    public static function loginAsGuest(int $guestNumber): bool
    {
        if ($guestNumber < 1 || $guestNumber > 3) {
            return false;
        }
        $guestCharID = 'guest0' . $guestNumber;
        $user = UserTable::findByCharId($guestCharID);
        if ($user === null) {
            return false;
        }
        // DB の照合順序は大文字小文字を区別しないため、厳密に確認する
        if ((string) ($user['char_id'] ?? '') !== $guestCharID) {
            return false;
        }

        Session::setLoginUserID((int) $user['id'], Session::LOGIN_DURATION_GUEST);
        self::$cachedUser = $user;
        return true;
    }

    public static function check(): bool
    {
        if (!Session::isLogin()) {
            self::$cachedUser = null;
            return false;
        }

        if (self::$cachedUser !== null) {
            return true;
        }

        $user = UserTable::findPublic(Session::getLoginUserID());
        if ($user === null) {
            Session::clearLoginKeys();
            self::$cachedUser = null;
            return false;
        }
        self::$cachedUser = $user;
        return true;
    }

    /**
     * @return array<string,mixed>|null
     */
    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }
        return self::$cachedUser;
    }

    /**
     * ログイン中のユーザーID。未ログインなら 0。
     */
    public static function id(): int
    {
        return self::check() ? (int) (self::$cachedUser['id'] ?? 0) : 0;
    }

    public static function verifyPassword(#[\SensitiveParameter] string $password): bool
    {
        $userID = self::id();
        if ($userID <= 0) {
            return false;
        }
        $record = UserTable::find($userID);
        if ($record === null) {
            return false;
        }
        $hash = (string) ($record['password'] ?? '');
        if ($hash === '') {
            return false;
        }
        if (password_verify($password, $hash)) {
            return true;
        }
        // 旧 MD5 も設定画面からの移行に限り許可
        return preg_match('/\A[a-f0-9]{32}\z/i', $hash) === 1
            && hash_equals(strtolower($hash), md5($password));
    }

    public static function logout(): void
    {
        self::$cachedUser = null;
        Session::logout();
    }

    public static function refresh(): void
    {
        self::$cachedUser = null;
    }
}
