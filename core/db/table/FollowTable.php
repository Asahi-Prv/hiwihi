<?php

declare(strict_types=1);

/**
 * follow テーブル。
 */
final class FollowTable
{
    /**
     * @return bool トグル後にフォローしていれば true
     */
    public static function toggle(int $followerID, int $followeeID): bool
    {
        if ($followerID <= 0 || $followeeID <= 0 || $followerID === $followeeID) {
            throw new InvalidArgumentException('自分自身はフォローできません。');
        }

        $pdow = DBConnector::getPdow();
        $deleted = $pdow->query(
            'DELETE FROM follow WHERE user_id = :follower AND followee_id = :followee',
            [':follower' => $followerID, ':followee' => $followeeID]
        )->rowCount();

        if ($deleted > 0) {
            return false;
        }

        try {
            $pdow->insert('follow', [
                'user_id' => $followerID,
                'followee_id' => $followeeID,
            ]);
            return true;
        } catch (PDOException) {
            return self::isFollowing($followerID, $followeeID);
        }
    }

    public static function isFollowing(int $followerID, int $followeeID): bool
    {
        return DBConnector::getPdow()->fetchColumn(
            'SELECT 1 FROM follow WHERE user_id = :follower AND followee_id = :followee LIMIT 1',
            [':follower' => $followerID, ':followee' => $followeeID]
        ) !== false;
    }

    public static function countFollowers(int $userID): int
    {
        return (int) DBConnector::getPdow()->fetchColumn(
            'SELECT COUNT(*) FROM follow WHERE followee_id = :user_id',
            [':user_id' => $userID]
        );
    }

    public static function countFollowing(int $userID): int
    {
        return (int) DBConnector::getPdow()->fetchColumn(
            'SELECT COUNT(*) FROM follow WHERE user_id = :user_id',
            [':user_id' => $userID]
        );
    }
}
