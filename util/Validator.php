<?php

declare(strict_types=1);

/**
 * 入力値バリデーション。
 *
 * エラーメッセージはプレーン文字列で保持し、表示側で必ずエスケープする。
 * DB の重複チェックは呼び出し側（ページ / サービス）で行う。
 */
final class Validator
{
    public const string ERRMSG_REQUIRED = '入力してください';
    public const string ERRMSG_INVALID_EMAIL = 'メールアドレスの形式が正しくありません';
    public const string ERRMSG_INVALID_USERID = 'ユーザーIDは3〜20文字の半角英数字とアンダーバーのみ使用可能です';
    public const string ERRMSG_RESERVED_USERID = 'このユーザーIDは使用できません';
    public const string ERRMSG_INVALID_PASSWORD = 'パスワードは8〜72文字の半角英数記号で入力してください';
    public const string ERRMSG_PASSWORD_MISMATCH = 'パスワードが一致しません';
    public const string ERRMSG_INVALID_NAME = 'ユーザー名は1〜50文字で入力してください';
    public const string ERRMSG_INVALID_BIO = 'bioは160文字以内で入力してください';
    public const string ERRMSG_INVALID_TWEET = 'ツイートは1〜140文字で入力してください';
    public const string ERRMSG_INVALID_LOGIN_ID = 'ユーザーIDまたはメールアドレスを入力してください';
    public const string ERRMSG_DUP_EMAIL = 'このメールアドレスはすでに登録されています';
    public const string ERRMSG_DUP_CHARID = 'このユーザーIDはすでに使用されています';

    /** @var array<string,list<string>> */
    private array $errors = [];

    public function add(string $key, string $message): void
    {
        if (!isset($this->errors[$key])) {
            $this->errors[$key] = [];
        }
        if (!in_array($message, $this->errors[$key], true)) {
            $this->errors[$key][] = $message;
        }
    }

    public function validateCharId(string $charId): void
    {
        $charId = trim($charId);
        if ($charId === '') {
            $this->add(KEY_CHARID, self::ERRMSG_REQUIRED);
            return;
        }
        if (
            preg_match('/\A[a-zA-Z0-9_]{' . CHAR_ID_MIN_LENGTH . ',' . CHAR_ID_MAX_LENGTH . '}\z/', $charId) !== 1
        ) {
            $this->add(KEY_CHARID, self::ERRMSG_INVALID_USERID);
            return;
        }
        if (in_array(strtolower($charId), RESERVED_CHAR_IDS, true)) {
            $this->add(KEY_CHARID, self::ERRMSG_RESERVED_USERID);
        }
    }

    public function validatePassword(string $password): void
    {
        if ($password === '') {
            $this->add(KEY_PASSWORD, self::ERRMSG_REQUIRED);
            return;
        }
        $length = strlen($password);
        if (
            $length < PASSWORD_MIN_LENGTH
            || $length > PASSWORD_MAX_LENGTH
            || preg_match('/\A[!-~]+\z/', $password) !== 1
        ) {
            $this->add(KEY_PASSWORD, self::ERRMSG_INVALID_PASSWORD);
        }
    }

    public function validatePasswordConfirmation(string $password, string $confirmation): void
    {
        if (!hash_equals($password, $confirmation)) {
            $this->add('password_confirm', self::ERRMSG_PASSWORD_MISMATCH);
        }
    }

    public function validateEmail(?string $email, bool $required = false): void
    {
        $email = $email === null ? '' : trim($email);
        if ($email === '') {
            if ($required) {
                $this->add(KEY_EMAIL, self::ERRMSG_REQUIRED);
            }
            return;
        }
        if (
            strlen($email) > EMAIL_MAX_LENGTH
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || !isValidUtf8($email)
        ) {
            $this->add(KEY_EMAIL, self::ERRMSG_INVALID_EMAIL);
        }
    }

    public function validateName(string $name): void
    {
        $name = trim($name);
        if ($name === '') {
            $this->add(KEY_NAME, self::ERRMSG_REQUIRED);
            return;
        }
        if (
            !isValidUtf8($name)
            || hasDisallowedControlChars($name)
            || textLength($name) > NAME_MAX_LENGTH
        ) {
            $this->add(KEY_NAME, self::ERRMSG_INVALID_NAME);
        }
    }

    public function validateBio(string $bio): void
    {
        if (!isValidUtf8($bio) || hasDisallowedControlChars($bio) || textLength($bio) > BIO_MAX_LENGTH) {
            $this->add(KEY_BIO, self::ERRMSG_INVALID_BIO);
        }
    }

    public function validateTweet(string $text): void
    {
        $text = trim($text);
        if (
            $text === ''
            || !isValidUtf8($text)
            || hasDisallowedControlChars($text)
            || textLength($text) > TWEET_MAX_LENGTH
        ) {
            $this->add('tweet', self::ERRMSG_INVALID_TWEET);
        }
    }

    public function validateLoginId(string $loginID): void
    {
        $loginID = trim($loginID);
        if (
            $loginID === ''
            || !isValidUtf8($loginID)
            || textLength($loginID) > 254
            || hasDisallowedControlChars($loginID)
        ) {
            $this->add(KEY_LOGINID, self::ERRMSG_INVALID_LOGIN_ID);
        }
    }

    public function hasErrors(?string $key = null): bool
    {
        if ($key === null) {
            return $this->errors !== [];
        }
        return isset($this->errors[$key]) && $this->errors[$key] !== [];
    }

    /**
     * @return array<string,list<string>>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * @return list<string>
     */
    public function errorsFor(string $key): array
    {
        return $this->errors[$key] ?? [];
    }

    public function firstError(): string
    {
        foreach ($this->errors as $messages) {
            if ($messages !== []) {
                return $messages[0];
            }
        }
        return '';
    }

    public function firstErrorFor(string $key): string
    {
        return $this->errors[$key][0] ?? '';
    }
}
