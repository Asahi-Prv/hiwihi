<?php

declare(strict_types=1);

/**
 * ファイルベースのレートリミッター。
 *
 * RateLimiter（セッション単位）と異なり、Cookie を削除しても制限が維持される。
 * ログイン失敗など、攻撃者がセッションを張り替えながら繰り返す攻撃の抑止に使う。
 *
 * - 保存先: data/ratelimit/<sha256(key)>.json
 * - 複数ワーカーでの競合は flock(LOCK_EX) で直列化する
 * - ファイル名にはキー（ログインID等）を含めない
 */
final class FileRateLimiter
{
    private const int GC_PROBABILITY = 2; // %（hit 時にお掃除する確率）
    private const int GC_MAX_AGE = 86400; // 秒

    private readonly string $path;

    public function __construct(
        private readonly string $key,
        private readonly int $maxAttempts = 5,
        private readonly int $windowSeconds = 900,
        private readonly ?int $lockSeconds = null,
    ) {
        $this->path = self::storageDir() . '/' . hash('sha256', $this->key) . '.json';
    }

    public function tooMany(): bool
    {
        $entry = $this->read();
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
        $entry = $this->read();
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
        $now = time();
        $window = $this->windowSeconds;
        $lockSeconds = $this->lockSeconds ?? $this->windowSeconds;
        $maxAttempts = $this->maxAttempts;
        $this->update(static function (?array $entry) use ($now, $window, $lockSeconds, $maxAttempts): array {
            if (
                $entry === null
                || (((int) ($entry['first'] ?? 0)) + $window <= $now && ($entry['locked_until'] ?? 0) <= $now)
            ) {
                $entry = ['count' => 0, 'first' => $now, 'locked_until' => 0];
            }
            $entry['count'] = (int) ($entry['count'] ?? 0) + 1;
            if ($entry['count'] >= $maxAttempts) {
                $entry['locked_until'] = $now + $lockSeconds;
            }
            return $entry;
        });
        $this->gc();
    }

    public function clear(): void
    {
        if (is_file($this->path)) {
            @unlink($this->path);
        }
    }

    /**
     * flock で排他しながらエントリを読み、$fn で更新して書き戻す。
     *
     * @param callable(?array{count:int,first:int,locked_until:int}):array{count:int,first:int,locked_until:int} $fn
     */
    private function update(callable $fn): void
    {
        $directory = self::storageDir();
        if (!is_dir($directory) && !@mkdir($directory, 0775, true) && !is_dir($directory)) {
            return; // 保存先を作れない場合は制限を掛けずに継続（可用性優先）
        }

        $handle = @fopen($this->path, 'c+');
        if ($handle === false) {
            return;
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                return;
            }
            $raw = stream_get_contents($handle);
            $entry = null;
            if (is_string($raw) && $raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded) && isset($decoded['count'], $decoded['first'], $decoded['locked_until'])) {
                    $entry = [
                        'count' => (int) $decoded['count'],
                        'first' => (int) $decoded['first'],
                        'locked_until' => (int) $decoded['locked_until'],
                    ];
                }
            }
            $entry = $fn($entry);
            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, (string) json_encode($entry, JSON_UNESCAPED_UNICODE));
            fflush($handle);
            flock($handle, LOCK_UN);
        } finally {
            fclose($handle);
        }
    }

    /**
     * @return array{count:int,first:int,locked_until:int}|null
     */
    private function read(): ?array
    {
        $raw = @file_get_contents($this->path);
        if ($raw === false || $raw === '') {
            return null;
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || !isset($decoded['count'], $decoded['first'], $decoded['locked_until'])) {
            return null;
        }
        return [
            'count' => (int) $decoded['count'],
            'first' => (int) $decoded['first'],
            'locked_until' => (int) $decoded['locked_until'],
        ];
    }

    private static function storageDir(): string
    {
        return HIWIHI_ROOT . '/data/ratelimit';
    }

    /**
     * 古いカウンタファイルを低確率で掃除する。
     */
    private function gc(): void
    {
        if (mt_rand(1, 100) > self::GC_PROBABILITY) {
            return;
        }
        $files = @glob(self::storageDir() . '/*.json') ?: [];
        foreach ($files as $file) {
            if (@filemtime($file) !== false && (time() - (int) @filemtime($file)) > self::GC_MAX_AGE) {
                @unlink($file);
            }
        }
    }
}
