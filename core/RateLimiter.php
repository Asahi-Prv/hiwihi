<?php

declare(strict_types=1);

/**
 * セッションベースの簡易レートリミッター。
 *
 * ログイン失敗・パスワードリセット要求の連打を抑止する。
 * Cookie を消せば回避できるため、本格運用では IP / アカウント単位の
 * 永続ストレージと併用すること。
 */
final class RateLimiter
{
    private const string SESSION_KEY = 'rate_limits';

    public function __construct(
        private readonly string $key,
        private readonly int $maxAttempts = 5,
        private readonly int $windowSeconds = 900,
        private readonly ?int $lockSeconds = null,
    ) {
    }

    public function tooMany(): bool
    {
        $entry = $this->entry();
        if ($entry === null) {
            return false;
        }
        $now = time();

        if (($entry['locked_until'] ?? 0) > $now) {
            return true;
        }
        if (($entry['first'] ?? 0) + $this->windowSeconds <= $now) {
            $this->clear();
            return false;
        }
        return ($entry['count'] ?? 0) >= $this->maxAttempts;
    }

    public function retryAfter(): int
    {
        $entry = $this->entry();
        if ($entry === null) {
            return 0;
        }
        $now = time();
        if (($entry['locked_until'] ?? 0) > $now) {
            return (int) $entry['locked_until'] - $now;
        }
        $remaining = (int) ($entry['first'] ?? 0) + $this->windowSeconds - $now;
        return max(0, $remaining);
    }

    public function hit(): void
    {
        Session::start();
        $now = time();
        $entry = $this->entry();

        if ($entry === null || (($entry['first'] ?? 0) + $this->windowSeconds <= $now && ($entry['locked_until'] ?? 0) <= $now)) {
            $entry = ['count' => 0, 'first' => $now, 'locked_until' => 0];
        }

        $entry['count'] = (int) ($entry['count'] ?? 0) + 1;
        if ($entry['count'] >= $this->maxAttempts) {
            $entry['locked_until'] = $now + ($this->lockSeconds ?? $this->windowSeconds);
        }

        $_SESSION[self::SESSION_KEY][$this->key] = $entry;
    }

    public function clear(): void
    {
        Session::start();
        unset($_SESSION[self::SESSION_KEY][$this->key]);
    }

    /**
     * @return array{count:int,first:int,locked_until:int}|null
     */
    private function entry(): ?array
    {
        Session::start();
        $value = $_SESSION[self::SESSION_KEY][$this->key] ?? null;
        if (!is_array($value)) {
            return null;
        }
        return [
            'count' => (int) ($value['count'] ?? 0),
            'first' => (int) ($value['first'] ?? 0),
            'locked_until' => (int) ($value['locked_until'] ?? 0),
        ];
    }
}
