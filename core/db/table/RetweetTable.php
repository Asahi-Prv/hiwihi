<?php

declare(strict_types=1);

/**
 * retweet テーブル。
 */
final class RetweetTable
{
    /**
     * @return bool トグル後にリツイートしていれば true
     */
    public static function toggle(int $userID, int $tweetID): bool
    {
        $pdow = DBConnector::getPdow();
        $deleted = $pdow->query(
            'DELETE FROM retweet WHERE user_id = :user_id AND tweet_id = :tweet_id',
            [':user_id' => $userID, ':tweet_id' => $tweetID]
        )->rowCount();

        if ($deleted > 0) {
            return false;
        }

        try {
            $pdow->insert('retweet', [
                'user_id' => $userID,
                'tweet_id' => $tweetID,
            ]);
            return true;
        } catch (PDOException) {
            return self::isRetweeted($userID, $tweetID);
        }
    }

    public static function isRetweeted(int $userID, int $tweetID): bool
    {
        return DBConnector::getPdow()->fetchColumn(
            'SELECT 1 FROM retweet WHERE user_id = :user_id AND tweet_id = :tweet_id LIMIT 1',
            [':user_id' => $userID, ':tweet_id' => $tweetID]
        ) !== false;
    }

    public static function count(int $tweetID): int
    {
        return (int) DBConnector::getPdow()->fetchColumn(
            'SELECT COUNT(*) FROM retweet WHERE tweet_id = :tweet_id',
            [':tweet_id' => $tweetID]
        );
    }
}
