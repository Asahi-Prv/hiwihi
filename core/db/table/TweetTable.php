<?php

declare(strict_types=1);

/**
 * tweet テーブル。
 *
 * タイムラインは「通常ツイート」と「リツイート」の UNION で表現する。
 */
final class TweetTable
{
    private const string FIELDS = 'x.id, x.user_id, x.text, x.replyto_id, x.post_time, x.edit_time,
        x.retweeter_id, x.is_retweet, x.sort_time,
        u.name, u.char_id, u.icon,
        ru.name AS retweeter_name, ru.char_id AS retweeter_char_id,
        (SELECT COUNT(*) FROM favorite f WHERE f.tweet_id = x.id) AS favorite_count,
        (SELECT COUNT(*) FROM retweet r2 WHERE r2.tweet_id = x.id) AS retweet_count,
        (SELECT COUNT(*) FROM tweet rp WHERE rp.replyto_id = x.id AND rp.delete_flag = 0) AS reply_count,
        CASE WHEN EXISTS (
            SELECT 1 FROM favorite f2 WHERE f2.tweet_id = x.id AND f2.user_id = :viewer_fav
        ) THEN 1 ELSE 0 END AS is_favorited,
        CASE WHEN EXISTS (
            SELECT 1 FROM retweet r3 WHERE r3.tweet_id = x.id AND r3.user_id = :viewer_rt
        ) THEN 1 ELSE 0 END AS is_retweeted';

    private const string UNION_SOURCE = '(SELECT t.id, t.user_id, t.text, t.replyto_id, t.post_time, t.edit_time,
            NULL AS retweeter_id, 0 AS is_retweet, t.post_time AS sort_time
        FROM tweet t
        WHERE t.delete_flag = 0
        UNION ALL
        SELECT t.id, t.user_id, t.text, t.replyto_id, t.post_time, t.edit_time,
            r.user_id AS retweeter_id, 1 AS is_retweet, r.regist_time AS sort_time
        FROM retweet r
        INNER JOIN tweet t ON t.id = r.tweet_id AND t.delete_flag = 0) x';

    public static function create(string $text, int $userID, ?int $replyToID = null): int
    {
        $now = date('Y-m-d H:i:s');
        $data = [
            'text' => $text,
            'user_id' => $userID,
            'post_time' => $now,
            'edit_time' => $now,
        ];
        if ($replyToID !== null && $replyToID > 0) {
            $data['replyto_id'] = $replyToID;
        }
        return DBConnector::getPdow()->insert('tweet', $data);
    }

    public static function update(int $id, int $userID, string $text): bool
    {
        $tweet = self::find($id);
        if ($tweet === null || (int) $tweet['user_id'] !== $userID) {
            return false;
        }
        DBConnector::getPdow()->update('tweet', [
            'text' => $text,
            'edit_time' => date('Y-m-d H:i:s'),
        ], $id);
        return true;
    }

    public static function softDelete(int $id, int $userID): bool
    {
        $tweet = self::find($id);
        if ($tweet === null || (int) $tweet['user_id'] !== $userID) {
            return false;
        }
        DBConnector::getPdow()->update('tweet', [
            'delete_flag' => 1,
            'edit_time' => date('Y-m-d H:i:s'),
        ], $id);
        return true;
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
            'SELECT * FROM tweet WHERE id = :id AND delete_flag = 0 LIMIT 1',
            [':id' => $id]
        );
    }

    public static function exists(int $id): bool
    {
        return self::find($id) !== null;
    }

    /**
     * @return array<string,mixed>|null
     */
    public static function findWithUser(int $id, int $viewerID): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $source = '(SELECT t.id, t.user_id, t.text, t.replyto_id, t.post_time, t.edit_time,
                NULL AS retweeter_id, 0 AS is_retweet, t.post_time AS sort_time
            FROM tweet t
            WHERE t.id = :id AND t.delete_flag = 0) x';

        $sql = 'SELECT ' . self::FIELDS . '
            FROM ' . $source . '
            INNER JOIN `user` u ON u.id = x.user_id AND u.delete_flag = 0
            LEFT JOIN `user` ru ON ru.id = x.retweeter_id AND ru.delete_flag = 0
            LIMIT 1';
        $row = DBConnector::getPdow()->fetch($sql, [
            ':id' => $id,
            ':viewer_fav' => $viewerID,
            ':viewer_rt' => $viewerID,
        ]);
        return $row === null ? null : self::normalize($row);
    }

    /**
     * @return list<array<string,mixed>>
     */
    public static function listTimeline(int $viewerID, int $limit = 10, int $offset = 0, bool $followingOnly = false): array
    {
        $sql = 'SELECT ' . self::FIELDS . '
            FROM ' . self::UNION_SOURCE . '
            INNER JOIN `user` u ON u.id = x.user_id AND u.delete_flag = 0
            LEFT JOIN `user` ru ON ru.id = x.retweeter_id AND ru.delete_flag = 0';
        $params = [
            ':viewer_fav' => $viewerID,
            ':viewer_rt' => $viewerID,
        ];

        if ($followingOnly) {
            $sql .= ' WHERE (
                x.user_id = :self_a
                OR x.retweeter_id = :self_b
                OR x.user_id IN (SELECT followee_id FROM follow WHERE user_id = :follower_a)
                OR x.retweeter_id IN (SELECT followee_id FROM follow WHERE user_id = :follower_b)
            )';
            $params[':self_a'] = $viewerID;
            $params[':self_b'] = $viewerID;
            $params[':follower_a'] = $viewerID;
            $params[':follower_b'] = $viewerID;
        }

        $sql .= ' ORDER BY x.sort_time DESC, x.id DESC ' . PDOWrapper::limitOffset($limit, $offset);

        return self::normalizeAll(DBConnector::getPdow()->fetchAll($sql, $params));
    }

    /**
     * @return list<array<string,mixed>>
     */
    public static function listByUser(int $userID, int $viewerID, int $limit = 10, int $offset = 0): array
    {
        $sql = 'SELECT ' . self::FIELDS . '
            FROM ' . self::UNION_SOURCE . '
            INNER JOIN `user` u ON u.id = x.user_id AND u.delete_flag = 0
            LEFT JOIN `user` ru ON ru.id = x.retweeter_id AND ru.delete_flag = 0
            WHERE (x.user_id = :uid_a OR x.retweeter_id = :uid_b)
            ORDER BY x.sort_time DESC, x.id DESC ' . PDOWrapper::limitOffset($limit, $offset);

        return self::normalizeAll(DBConnector::getPdow()->fetchAll($sql, [
            ':viewer_fav' => $viewerID,
            ':viewer_rt' => $viewerID,
            ':uid_a' => $userID,
            ':uid_b' => $userID,
        ]));
    }

    /**
     * @return list<array<string,mixed>>
     */
    public static function listReplies(int $tweetID, int $viewerID, int $limit = 50): array
    {
        $source = '(SELECT t.id, t.user_id, t.text, t.replyto_id, t.post_time, t.edit_time,
                NULL AS retweeter_id, 0 AS is_retweet, t.post_time AS sort_time
            FROM tweet t
            WHERE t.replyto_id = :reply_to AND t.delete_flag = 0) x';

        $sql = 'SELECT ' . self::FIELDS . '
            FROM ' . $source . '
            INNER JOIN `user` u ON u.id = x.user_id AND u.delete_flag = 0
            LEFT JOIN `user` ru ON ru.id = x.retweeter_id AND ru.delete_flag = 0
            ORDER BY x.sort_time ASC, x.id ASC ' . PDOWrapper::limitOffset($limit, 0, 100);

        return self::normalizeAll(DBConnector::getPdow()->fetchAll($sql, [
            ':viewer_fav' => $viewerID,
            ':viewer_rt' => $viewerID,
            ':reply_to' => $tweetID,
        ]));
    }

    public static function countByUser(int $userID): int
    {
        return (int) DBConnector::getPdow()->fetchColumn(
            'SELECT COUNT(*) FROM tweet WHERE user_id = :user_id AND delete_flag = 0',
            [':user_id' => $userID]
        );
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private static function normalize(array $row): array
    {
        $row['id'] = (int) ($row['id'] ?? 0);
        $row['user_id'] = (int) ($row['user_id'] ?? 0);
        $row['replyto_id'] = isset($row['replyto_id']) ? (int) $row['replyto_id'] : null;
        $row['retweeter_id'] = isset($row['retweeter_id']) ? (int) $row['retweeter_id'] : null;
        $row['favorite_count'] = (int) ($row['favorite_count'] ?? 0);
        $row['retweet_count'] = (int) ($row['retweet_count'] ?? 0);
        $row['reply_count'] = (int) ($row['reply_count'] ?? 0);
        $row['is_favorited'] = (bool) ($row['is_favorited'] ?? false);
        $row['is_retweeted'] = (bool) ($row['is_retweeted'] ?? false);
        $row['is_retweet'] = (bool) ($row['is_retweet'] ?? false);
        return $row;
    }

    /**
     * @param list<array<string,mixed>> $rows
     * @return list<array<string,mixed>>
     */
    private static function normalizeAll(array $rows): array
    {
        return array_map(self::normalize(...), $rows);
    }
}
