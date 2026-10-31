-- ============================================================
-- hiwihi database dump (2026 refresh)
-- MySQL 5.7+ / MariaDB 10.2+
-- phpMyAdmin 等で hiwihi データベースを選択してインポートしてください。
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET NAMES utf8mb4;

-- --------------------------------------------------------
-- user
-- --------------------------------------------------------
CREATE TABLE `user` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(254) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `icon` varchar(255) DEFAULT NULL,
  `name` varchar(50) NOT NULL,
  `bio` text,
  `delete_flag` tinyint(1) NOT NULL DEFAULT '0',
  `char_id` varchar(32) NOT NULL,
  `regist_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `edit_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_char_id` (`char_id`),
  UNIQUE KEY `uq_user_email` (`email`),
  KEY `idx_user_delete_flag` (`delete_flag`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ゲストユーザーのパスワードは全員 `hiwihi-guest`（通常ログインも可能）。
-- 本番環境では必ず変更してください。
INSERT INTO `user` (`id`, `email`, `password`, `icon`, `name`, `bio`, `delete_flag`, `char_id`, `regist_time`, `edit_time`) VALUES
(1, 'guest01@mail.com', '$2y$12$lzLc7ZH2GchSa/qYXvVRqO6CmI3oFu67GKlYN316LFT2abGhdFTnO', NULL, 'ゲスト01', 'ヒウィッヒヒーはじめました！', 0, 'guest01', '2019-03-29 16:55:44', '2019-04-17 18:34:30'),
(2, 'guest02@mail.com', '$2y$12$lzLc7ZH2GchSa/qYXvVRqO6CmI3oFu67GKlYN316LFT2abGhdFTnO', NULL, 'ゲスト02', 'ヒウィッヒヒーはじめたわ！', 0, 'guest02', '2019-03-29 16:55:44', '2019-04-17 18:35:20'),
(3, 'guest03@mail.com', '$2y$12$lzLc7ZH2GchSa/qYXvVRqO6CmI3oFu67GKlYN316LFT2abGhdFTnO', NULL, 'ゲスト03', 'ヒウィッヒヒーはじめたぜ！', 0, 'guest03', '2019-03-29 16:55:44', '2019-04-17 18:35:38');

-- --------------------------------------------------------
-- tweet
-- --------------------------------------------------------
CREATE TABLE `tweet` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `text` text NOT NULL,
  `user_id` int(11) NOT NULL,
  `replyto_id` int(11) DEFAULT NULL,
  `post_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `edit_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `delete_flag` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `idx_tweet_user_post` (`user_id`, `post_time`),
  KEY `idx_tweet_post_time` (`post_time`),
  KEY `idx_tweet_replyto` (`replyto_id`),
  KEY `idx_tweet_delete_flag` (`delete_flag`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tweet` (`id`, `text`, `user_id`, `replyto_id`, `post_time`, `edit_time`, `delete_flag`) VALUES
(1, '#はじめてのツイート', 1, NULL, '2019-04-18 17:15:05', '2019-04-18 17:15:05', 0),
(2, 'ツイッターはじめました！！', 2, NULL, '2019-04-18 18:09:20', '2019-04-18 18:09:20', 0),
(3, 'いえーーーい！', 3, NULL, '2019-04-18 18:09:26', '2019-04-18 18:09:26', 0);

-- --------------------------------------------------------
-- favorite
-- --------------------------------------------------------
CREATE TABLE `favorite` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `tweet_id` int(11) NOT NULL,
  `regist_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_favorite_user_tweet` (`user_id`, `tweet_id`),
  KEY `idx_favorite_tweet` (`tweet_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- follow
-- --------------------------------------------------------
CREATE TABLE `follow` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `followee_id` int(11) NOT NULL,
  `follow_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_follow_user_followee` (`user_id`, `followee_id`),
  KEY `idx_follow_followee` (`followee_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- retweet
-- --------------------------------------------------------
CREATE TABLE `retweet` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `tweet_id` int(11) NOT NULL,
  `regist_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_retweet_user_tweet` (`user_id`, `tweet_id`),
  KEY `idx_retweet_tweet` (`tweet_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- password_reset
-- --------------------------------------------------------
CREATE TABLE `password_reset` (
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
