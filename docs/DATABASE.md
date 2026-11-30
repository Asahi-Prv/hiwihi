# データベース設計

- DBMS: MySQL 5.7+ / MariaDB 10.2+
- データベース名: `hiwihi`
- 文字コード: `utf8mb4` / `utf8mb4_unicode_ci`
- エンジン: InnoDB
- 正: [../dbExport_hiwihi.sql](../dbExport_hiwihi.sql)

## ER 図

```text
user 1 ──── * tweet          (tweet.user_id)
user 1 ──── * tweet          (tweet.replyto_id → 自己参照)
user 1 ──── * favorite * ─── 1 tweet
user 1 ──── * retweet  * ─── 1 tweet
user 1 ──── * follow   * ─── 1 user
user 1 ──── * password_reset
```

外部キー制約は使わず、アプリケーション側で整合性を保ちます（削除は `delete_flag` による論理削除が中心）。

## user

| カラム | 型 | NULL | 説明 |
|---|---|---|---|
| `id` | int PK AUTO_INCREMENT | NO | 内部 ID |
| `char_id` | varchar(32) | NO | ログイン ID / URL 用 ID。UNIQUE |
| `email` | varchar(254) | YES | パスワード再設定用。UNIQUE（NULL 複数可） |
| `password` | varchar(255) | NO | bcrypt（`$2y$...`）。旧 MD5 はログイン成功時に移行 |
| `name` | varchar(50) | NO | 表示名（変更可能） |
| `bio` | text | YES | 自己紹介（160 文字まで） |
| `icon` | varchar(255) | YES | `uploads/` 内のファイル名（32〜64 hex + 拡張子） |
| `delete_flag` | tinyint(1) | NO | 0=有効 / 1=削除 |
| `regist_time` / `edit_time` | datetime | NO | 登録・更新時刻 |

インデックス: `uq_user_char_id`、`uq_user_email`、`idx_user_delete_flag`

> `char_id` は大文字小文字を区別しない照合順序です。ゲストログインは PHP 側で完全一致を追加確認しています。

## tweet

| カラム | 型 | NULL | 説明 |
|---|---|---|---|
| `id` | int PK AUTO_INCREMENT | NO | ツイート ID |
| `user_id` | int | NO | 投稿者 |
| `text` | text | NO | 本文（140 文字） |
| `replyto_id` | int | YES | 返信先ツイート。NULL なら通常投稿 |
| `post_time` / `edit_time` | datetime | NO | 投稿・編集時刻 |
| `delete_flag` | tinyint(1) | NO | 論理削除 |

インデックス: `idx_tweet_user_post (user_id, post_time)`、`idx_tweet_post_time`、`idx_tweet_replyto`、`idx_tweet_delete_flag`

### タイムラインの UNION

`TweetTable` は「通常ツイート」と「リツイート」を `UNION ALL` で 1 行ずつに正規化し、`sort_time` で並べます。

- 通常: `is_retweet=0`、`sort_time=post_time`
- RT: `is_retweet=1`、`retweeter_id=RT した人`、`sort_time=retweet.regist_time`

プロフィールには RT も含まれます。削除済みツイートへの RT は UNION 時に除外されます。

## favorite

| カラム | 型 | 説明 |
|---|---|---|
| `id` | int PK | |
| `user_id` | int | ふぁぼした人 |
| `tweet_id` | int | 対象ツイート |
| `regist_date` | datetime | 登録時刻 |

`UNIQUE (user_id, tweet_id)`。トグル実装は DELETE → INSERT の順で、同時 INSERT の重複は握りつぶして現在値を返します。

## retweet

| カラム | 型 | 説明 |
|---|---|---|
| `id` | int PK | |
| `user_id` | int | RT した人 |
| `tweet_id` | int | 対象ツイート |
| `regist_time` | datetime | RT 時刻（タイムラインの並び順に使用） |

`UNIQUE (user_id, tweet_id)`。

## follow

| カラム | 型 | 説明 |
|---|---|---|
| `id` | int PK | |
| `user_id` | int | フォローする人 |
| `followee_id` | int | フォローされる人 |
| `follow_date` | datetime | 登録時刻 |

`UNIQUE (user_id, followee_id)`。自分自身はアプリ側で拒否します。

## password_reset

| カラム | 型 | 説明 |
|---|---|---|
| `id` | int PK | |
| `user_id` | int | 対象ユーザー |
| `token_hash` | char(64) | 平文トークンの SHA-256。UNIQUE |
| `expires_at` | datetime | 有効期限（発行 +30 分） |
| `used_at` | datetime | 使用済み日時。NULL は未使用 |
| `created_at` | datetime | 発行時刻 |

平文トークンは DB に保存しません。照合は `token_hash` の完全一致で行います。

## 初期データ

`dbExport_hiwihi.sql` にゲスト 3 名とサンプルツイート 3 件を含みます。

| char_id | 表示名 | 初期パスワード |
|---|---|---|
| `guest01` | ゲスト01 | `hiwihi-guest` |
| `guest02` | ゲスト02 | `hiwihi-guest` |
| `guest03` | ゲスト03 | `hiwihi-guest` |

本番で使う場合はパスワードを変更してください。

## スキーマ変更の手順

1. 既存データのバックアップを取る
2. `dbExport_hiwihi.sql` に最終形を反映する
3. 既存環境向けの差分 SQL が必要なら `dbExport_hiwihi.sql` と重複しない形で用意する
4. `core/db/table/` のマッピングと [AJAX_API.md](AJAX_API.md) を更新する
5. `DBConnector` は `SET time_zone` を PHP と同期するため、日時カラムは `datetime` のまま UTC ではなくアプリ TZ で保存される点に注意

> 旧 `user` テーブルと `users` テーブルが併存していた時期があります。現行コードが使うのは `user`（単数）だけです。
