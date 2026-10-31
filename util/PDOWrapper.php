<?php

declare(strict_types=1);

/**
 * PDO の薄いラッパー。
 *
 * - ERRMODE_EXCEPTION
 * - ネイティブプリペアドステートメント
 * - テーブル名・カラム名はホワイトリスト形式で検証
 */
final class PDOWrapper
{
    private readonly PDO $pdo;

    /**
     * @param array<int,mixed>|null $options
     */
    public function __construct(string $dsn, ?string $user = null, ?string $password = null, ?array $options = null)
    {
        $defaultOptions = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ];
        if (class_exists(\Pdo\Mysql::class)) {
            // PHP 8.5 以降は Pdo\Mysql の定数を使う（PDO::MYSQL_* は非推奨）
            $defaultOptions[\Pdo\Mysql::ATTR_USE_BUFFERED_QUERY] = true;
        } elseif (defined('PDO::MYSQL_ATTR_USE_BUFFERED_QUERY')) {
            $defaultOptions[(int) constant('PDO::MYSQL_ATTR_USE_BUFFERED_QUERY')] = true;
        }

        $this->pdo = new PDO($dsn, $user, $password, $options ?? $defaultOptions);
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    /**
     * @param array<string|int,mixed> $params
     */
    public function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * @param array<string|int,mixed> $params
     * @return array<string,mixed>|null
     */
    public function fetch(string $sql, array $params = []): ?array
    {
        $result = $this->query($sql, $params)->fetch(PDO::FETCH_ASSOC);
        return $result === false ? null : $result;
    }

    /**
     * @param array<string|int,mixed> $params
     * @return list<array<string,mixed>>
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        /** @var list<array<string,mixed>> $rows */
        $rows = $this->query($sql, $params)->fetchAll(PDO::FETCH_ASSOC);
        return $rows;
    }

    public function fetchColumn(string $sql, array $params = []): mixed
    {
        return $this->query($sql, $params)->fetchColumn();
    }

    /**
     * @param array<string,mixed> $data
     */
    public function insert(string $table, array $data): int
    {
        if ($data === []) {
            throw new InvalidArgumentException('INSERT するデータが空です。');
        }
        $this->assertIdentifier($table);

        $columns = [];
        $placeholders = [];
        $params = [];
        foreach ($data as $column => $value) {
            $column = (string) $column;
            $this->assertIdentifier($column);
            $columns[] = $this->quoteIdentifier($column);
            $placeholders[] = ':' . $column;
            $params[':' . $column] = $value;
        }

        $sql = 'INSERT INTO ' . $this->quoteIdentifier($table)
            . ' (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $placeholders) . ')';
        $this->query($sql, $params);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param array<string,mixed> $data
     */
    public function update(string $table, array $data, int $id): int
    {
        if ($data === []) {
            throw new InvalidArgumentException('UPDATE するデータが空です。');
        }
        $this->assertIdentifier($table);

        $set = [];
        $params = [];
        foreach ($data as $column => $value) {
            $column = (string) $column;
            $this->assertIdentifier($column);
            $set[] = $this->quoteIdentifier($column) . ' = :' . $column;
            $params[':' . $column] = $value;
        }
        $params[':id'] = $id;

        $sql = 'UPDATE ' . $this->quoteIdentifier($table)
            . ' SET ' . implode(', ', $set)
            . ' WHERE id = :id';
        return $this->query($sql, $params)->rowCount();
    }

    /**
     * SQL に埋め込む LIMIT / OFFSET を安全な整数に変換する。
     */
    public static function limitOffset(int $limit, int $offset, int $maxLimit = 50): string
    {
        $limit = max(1, min($maxLimit, $limit));
        $offset = max(0, $offset);
        return sprintf('LIMIT %d OFFSET %d', $limit, $offset);
    }

    private function quoteIdentifier(string $identifier): string
    {
        return '`' . $identifier . '`';
    }

    private function assertIdentifier(string $identifier): void
    {
        if (preg_match('/\A[a-zA-Z_][a-zA-Z0-9_]*\z/', $identifier) !== 1) {
            throw new InvalidArgumentException('不正な識別子です: ' . $identifier);
        }
    }
}
