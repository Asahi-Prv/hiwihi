# アーキテクチャ

PHP 8.5 のクラシックなサーバーサイド構成です。フレームワーク・Composer は使いません。

## リクエストの流れ

```text
ブラウザ
  │  GET /timeline  （Apache .htaccess または router.php が /timeline.php に解決）
  ▼
timeline.php
  ├─ include/redirect2login.php ─ importCore.php（config / 定数 / ヘルパー / セッション / CSRF / 認証）
  ├─ include/tweetList.php などの部品
  ├─ TweetTable::listTimeline() ─ DBConnector ─ PDOWrapper ─ PDO
  └─ include/header.php → HTML → include/footer.php
```

AJAX は `include/ajaxBootstrap.php` が同じ `importCore.php` を読み、`ajaxRequirePost()` / `ajaxRequireLogin()` / `ajaxRequireCsrf()` を順に通します。

## レイヤー

| レイヤー | 場所 | 責務 |
|---|---|---|
| エントリポイント | ルート直下 `*.php` | 認証ガード、入力収集、画面遷移 |
| 共通部品 | `include/` | ヘッダー・フッター・ツイート描画・リダイレクト |
| ドメイン | `core/` | Auth / Session / CSRF / RateLimiter / 定数 / ヘルパー |
| テーブル | `core/db/table/` | テーブル単位のクエリと整形 |
| DB 基盤 | `core/db/DBConnector.php`、`util/PDOWrapper.php` | 接続、識別子検証、LIMIT 安全化 |
| 入力検証 | `util/Validator.php` | 文字種・長さ・重複・UTF-8 検証 |
| メール | `util/Mailer.php` | `mail` / `log` ドライバ |
| フロント | `js/`、`css/` | jQuery 3.7 + 素の CSS |

## 公開ページ

| パス | ファイル | 認証 | 役割 |
|---|---|---|---|
| `/` | `index.php` | 不要（ログイン済みは `/timeline`） | ランディング・ゲストログイン |
| `/about` | `about.php` | 不要 | サービス紹介 |
| `/login` | `login.php` | 不要（ログイン済みは `/timeline`） | ログイン |
| `/signup` | `signup.php` | 不要（ログイン済みは `/timeline`） | 新規登録 |
| `/logout` | `logout.php` | POST のみ | ログアウト |
| `/guestLogin` | `guestLogin.php` | POST のみ | ゲストログイン（`g=1..3`） |
| `/timeline` | `timeline.php` | 必須 | 全体 / フォロー中タイムライン |
| `/tweet?id=` | `tweet.php` | 必須 | ツイート詳細・返信 |
| `/user?u=` | `user.php` | 必須 | マイページ / 他人のプロフィール |
| `/settings` | `settings.php` | 必須 | パスワード変更 |
| `/pass_reminder` | `pass_reminder.php` | 不要 | 再設定メール送信 |
| `/reset_password?token=` | `reset_password.php` | 不要 | 新パスワード設定 |
| `/debugLogin` | `debugLogin.php` | デバッグ限定 | ユーザー切り替え |
| 任意 | `404.php` | - | 404 / 419 表示 |

認証ガードは include 1 行で統一しています。

```php
require_once __DIR__ . '/include/redirect2login.php';   // 未ログイン → /login
require_once __DIR__ . '/include/redirect2timeline.php'; // ログイン済み → /timeline
```

## 主要クラス

| クラス | 責務 | 主な API |
|---|---|---|
| `Auth` | ログイン / ログアウト / 現在ユーザー | `login()` `loginAsGuest()` `id()` `user()` `verifyPassword()` |
| `Session` | セッション開始・フラッシュ・CSRF 保管 | `flash()` `pullFlashes()` `regenerateId()` |
| `Csrf` | トークン発行・検証 | `field()` `validate()` `requireValid()` |
| `DBConnector` | PDO シングルトン | `getPdow()` `setPdow()`（テスト用） |
| `UserTable` | ユーザー CRUD と表示名・アイコン URL | `findByCharId()` `findPublic()` `create()` |
| `TweetTable` | ツイート・UNION タイムライン | `listTimeline()` `listByUser()` `findWithUser()` |
| `FavoriteTable` / `RetweetTable` | ふぁぼ / RT のトグルと件数 | `toggle()` `count()` |
| `FollowTable` | フォロー関係と件数 | `toggle()` `countFollowers()` |
| `RateLimiter` | セッション単位の試行制限 | `tooMany()` `hit()` `clear()` |
| `FileRateLimiter` | アカウント / IP 単位の永続制限 | 同上（`data/ratelimit/`） |

`importCore.php` のオートローダーは `core/`、`core/db/`、`core/db/table/`、`util/` を ASCII クラス名で探索します。名前空間は使いません。

## HTML の組み立て

- `include/header.php` が `<!doctype html>` から `<header>` までを出力。`$pageTitle` と `Auth::check()` を参照
- ページ本体は `main` 内に直接書く
- ツイート 1 件は `include/tweet_box.php` の `renderTweet()`、一覧は `tweetList.php` の `renderTweetList()`
- `include/footer.php` がフッターと閉じタグを出力。デバッグ時のみ `footer_debug.php` も読み込む

部品ファイルは先頭で `get_included_files()` を確認し、単体アクセスなら 403 を返します。新規の include ファイルにも同じガードを入れてください。

## エラー処理

`importCore.php` が以下を設定します。

- `set_error_handler`: 警告も `ErrorException` に変換（`@` 抑制は尊重）
- `set_exception_handler`: AJAX は JSON 500、通常は HTML 500。詳細は `APP_DEBUG` 時のみ
- `dlog()`: `log/` に日次ファイルで記録
- `router.php`: 未知パスは 404 ページ

## ページ / API の追加手順

1. ルートに `foo.php` を作る（`declare(strict_types=1)` + `importCore.php`）
2. 認証が必要なら `redirect2login.php` を先頭に置く
3. `core/const.php` に `PAGE_FOO` を追加し、必要なら `RESERVED_CHAR_IDS` に `foo` を入れる
4. ヘッダー / フッターのリンクは `echoHeaderLink(PAGE_FOO, '表示名')`
5. AJAX は `ajax/foo.php` に置き、`ajaxRequirePost()` → `ajaxRequireLogin()` → `ajaxRequireCsrf()` の順で呼ぶ
6. `router.php` は英数字 + アンダースコアのみ解決する。ハイフン付き URL が必要ならルーターの正規表現を拡張する
7. CSS / JS はページ末尾で `<script src="js/foo.js">` の形で読み込む

## 設計上の注意

- `include/` と `util/` は Web 公開しない前提。Apache 以外では Web サーバー側の deny 設定が必要
- `Auth::user()` は内部キャッシュを持つ。プロフィール更新後は `Auth::refresh()` を呼ぶ
- `char_id` は DB 上で大文字小文字を区別しない。厳密比較が必要な箇所は PHP 側でも確認する
- タイムラインは投稿数に比例して UNION が重くなる。大規模化時は `EXPLAIN` とインデックス追加を検討する
- テンプレート内の URL は拡張子なしで書く。`redirect()` が `.php` を剥がすが、テンプレートは自動変換されない
