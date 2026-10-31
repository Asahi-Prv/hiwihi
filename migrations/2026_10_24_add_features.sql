-- ============================================================
-- hiwihi 2026 refresh migration
--
-- 既存の dbExport_hiwihi.sql から作成済みの DB に対して 1 回実行します。
-- 実行前に必ずバックアップを取得してください。
-- MySQL 5.7+ / MariaDB 10.2+ を想定しています。
-- ============================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

START TRANSACTION;

-- ------------------------------------------------------------
-- 1. 既存データのクリーンアップ
-- ------------------------------------------------------------

-- 旧 dump では guest03 の char_id が guest02 になっていた
UPDATE `user`
SET `char_id` = 'guest03'
WHERE `char_id` = 'guest02'
  AND `email` = 'guest03@mail.com';

-- char_id の重複を解消（先頭の 1 件だけ残す）
CREATE TEMPORARY TABLE `tmp_dup_char_id` AS
SELECT `char_id`, MIN(`id`) AS `keep_id`
FROM `user`
WHERE `char_id` IS NOT NULL AND `char_id` <> ''
GROUP BY `char_id`
HAVING COUNT(*) > 1;

UPDATE `user` AS u
INNER JOIN `tmp_dup_char_id` AS d ON d.`char_id` = u.`char_id` AND u.`id` <> d.`keep_id`
SET u.`char_id` = CONCAT(LEFT(u.`char_id`, 24), '_', u.`id`);

DROP TEMPORARY TABLE `tmp_dup_char_id`;

-- メールアドレスの重複を解消（NULL は重複扱いしない）
UPDATE `user` SET `email` = NULL WHERE `email` = 'dummy@mail.address';

CREATE TEMPORARY TABLE `tmp_dup_email` AS
SELECT `email`, MIN(`id`) AS `keep_id`
FROM `user`
WHERE `email` IS NOT NULL AND `email` <> ''
GROUP BY `email`
HAVING COUNT(*) > 1;

UPDATE `user` AS u
INNER JOIN `tmp_dup_email` AS d ON d.`email` = u.`email` AND u.`id` <> d.`keep_id`
SET u.`email` = NULL;

DROP TEMPORARY TABLE `tmp_dup_email`;

-- ------------------------------------------------------------
-- 2. 文字コードを utf8mb4 に統一
-- ------------------------------------------------------------
ALTER TABLE `user` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `tweet` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `favorite` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `follow` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `retweet` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. 重複行の削除（ユニークキー追加前）
-- ------------------------------------------------------------
DELETE f1 FROM `favorite` AS f1
INNER JOIN `favorite` AS f2
    ON f1.`user_id` = f2.`user_id`
   AND f1.`tweet_id` = f2.`tweet_id`
   AND f1.`id` > f2.`id`;

DELETE f1 FROM `follow` AS f1
INNER JOIN `follow` AS f2
    ON f1.`user_id` = f2.`user_id`
   AND f1.`followee_id` = f2.`followee_id`
   AND f1.`id` > f2.`id`;

DELETE r1 FROM `retweet` AS r1
INNER JOIN `retweet` AS r2
    ON r1.`user_id` = r2.`user_id`
   AND r1.`tweet_id` = r2.`tweet_id`
   AND r1.`id` > r2.`id`;

-- ------------------------------------------------------------
-- 4. インデックス / ユニークキー
-- ------------------------------------------------------------
ALTER TABLE `user`
    ADD UNIQUE KEY `uq_user_char_id` (`char_id`(32)),
    ADD UNIQUE KEY `uq_user_email` (`email`(191)),
    ADD KEY `idx_user_delete_flag` (`delete_flag`);

ALTER TABLE `tweet`
    ADD KEY `idx_tweet_user_post` (`user_id`, `post_time`),
    ADD KEY `idx_tweet_post_time` (`post_time`),
    ADD KEY `idx_tweet_replyto` (`replyto_id`),
    ADD KEY `idx_tweet_delete_flag` (`delete_flag`);

ALTER TABLE `favorite`
    ADD UNIQUE KEY `uq_favorite_user_tweet` (`user_id`, `tweet_id`),
    ADD KEY `idx_favorite_tweet` (`tweet_id`);

ALTER TABLE `follow`
    ADD UNIQUE KEY `uq_follow_user_followee` (`user_id`, `followee_id`),
    ADD KEY `idx_follow_followee` (`followee_id`);

ALTER TABLE `retweet`
    ADD UNIQUE KEY `uq_retweet_user_tweet` (`user_id`, `tweet_id`),
    ADD KEY `idx_retweet_tweet` (`tweet_id`);

-- ------------------------------------------------------------
-- 5. パスワードリセット
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `password_reset` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `user_id` int(11) NOT NULL,
    `token_hash` char(64) NOT NULL,
    `expires_at` datetime NOT NULL,
    `used_at` datetime DEFAULT NULL,
    `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_password_reset_token` (`token_hash`),
    KEY `idx_password_reset_user` (`user_id`),
    KEY `idx_password_reset_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

COMMIT;

-- 完了後、アプリの config.php / .env で DB_CHARSET を utf8mb4 のまま利用してください。
