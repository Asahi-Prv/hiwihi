<?php

declare(strict_types=1);

/**
 * favorite テーブル（ふぁぼ）。
 */
final class FavoriteTable
{
    /**
     * ふぁぼをトグルする。
     *
     * @return bool トグル後にふぁぼされていれば true
     */
    public static function toggle(int $userID, int $tweetID): bool
    {
        $pdow = DBConnector::getPdow();
        $deleted = $pdow->query(
            'DELETE FROM favorite WHERE user_id = :user_id AND tweet_id = :tweet_id',
            [':user_id' => $userID, ':tweet_id' => $tweetID]
        )->rowCount();

        if ($deleted > 0) {
            return false;
        }

        try {
            $pdow->insert('favorite', [
                'user_id' => $userID,
                'tweet_id' => $tweetID,
            ]);
            return true;
        } catch (PDOException) {
            // 同時リクエストで既に登録されていた場合
            return self::isFavorited($userID, $tweetID);
        }
    }

    public static function isFavorited(int $userID, int $tweetID): bool
    {
        return DBConnector::getPdow()->fetchColumn(
            'SELECT 1 FROM favorite WHERE user_id = :user_id AND tweet_id = :tweet_id LIMIT 1',
            [':user_id' => $userID, ':tweet_id' => $tweetID]
        ) !== false;
    }

    public static function count(int $tweetID): int
    {
        return (int) DBConnector::getPdow()->fetchColumn(
            'SELECT COUNT(*) FROM favorite WHERE tweet_id = :tweet_id',
            [':tweet_id' => $tweetID]
        );
    }
}
