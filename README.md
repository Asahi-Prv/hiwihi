# ﾋｩｨｯﾋﾋｰ （hiwihi）

## Overview - 概要

ﾋｳｨｯﾋﾋｰ(hiwihi) は、とある駆け出しエンジニアが練習のために作った twitter もどきの Web サービスです。

### 公開URL
https://ce-ya.net/app/hiwihi

## Screenshot

![トップページ](https://i.imgur.com/hhz71k0.png)
![タイムライン](https://i.imgur.com/MUlMc6C.png)

## Description - 詳細

PHP + MySQL + JavaScript + CSS + HTML の練習用に作った Twitter のパチモノです。

2026 年に PHP 8.5 向けのリファクタリング、セキュリティ修正、未実装機能の追加を行いました。

* PHP 8.3 以上（8.5 推奨）
* MySQL 5.7+ / MariaDB 10.2+
* mbstring は推奨（無くても動作します）
* GD / exif は不要（アップロード検証は `getimagesize()` を使用）

## Feature - 機能

* ユーザー登録（メールアドレスは任意。登録するとパスワード再設定が可能）
* ログイン / ログアウト
* ツイート投稿・編集・削除
* 全体タイムライン（10件ずつ、リツイートも表示）
* フォロー中タイムライン
* プロフィール編集（ユーザー名、bio、アイコン）
* ユーザーページ（そのユーザーのツイートとリツイートを表示）
* ツイート詳細ページ
* リプライ（返信）
* フォロー / フォロワー
* ふぁぼ（お気に入り）
* リツイート
* パスワードリマインダー（トークン方式 / 30分有効）
* ログイン中のパスワード変更
* ゲストログイン（ユーザー登録なしで試せる）

## Setup - セットアップ

### 1. 依存関係

PHP 8.3 以上と MySQL / MariaDB を用意してください。

### 2. DB

新規インストールの場合:

1. phpMyAdmin などで `hiwihi` データベースを作成
2. `dbExport_hiwihi.sql` をインポート

既存の DB をアップデートする場合:

1. **必ずバックアップを取得**
2. `migrations/2026_10_24_add_features.sql` を **1 回だけ** インポート
   （同じマイグレーションを再実行すると、既存のインデックスと重複してエラーになります）

### 3. 設定

```sh
cp .env.example .env
```

`.env` を編集して DB のユーザー名・パスワードを合わせてください。

```
DB_HOST=127.0.0.1
DB_NAME=hiwihi
DB_USERNAME=root
DB_PASSWORD=
```

本番では root ではなく、`migrations/2026_10_30_create_app_user.sql` で作成する最小権限ユーザー（SELECT / INSERT / UPDATE / DELETE のみ）を使用してください。

`config.php` は環境変数が無い場合のデフォルト値を持っています。
本番環境では `APP_DEBUG=false`、`APP_URL` を実際の URL に設定してください。

### 3.5 開発サーバーの起動（拡張子なし URL）

```sh
php -S 127.0.0.1:8080 -t . router.php
```

`router.php` は拡張子なし URL（`/login` `/timeline` など）を対応する `.php` に解決し、
機密ファイルへの直接アクセスを拒否します。既存の `.php` 付き URL も引き続き有効です。

### 4. 書き込み権限

以下のディレクトリを Web サーバーから書き込み可能にしてください（自動作成も試みます）。

* `uploads/` … プロフィール画像
* `session/` … セッション
* `log/` … エラーログ・開発用メールログ
* `data/` … レートリミッターのカウンタ（総当たり対策）

`uploads/` には PHP の実行を禁止する `.htaccess` を置いています。Apache 以外（Nginx 等）では、アップロードディレクトリで PHP を実行しない設定を必ず行ってください。
同じく Nginx など `.htaccess` を読まない環境では、`log/`、`session/`、`data/`、`migrations/`、`core/`、`include/`、`util/`、`config.php`、`router.php`、`.env`、`*.sql`、`*.md` への直接アクセスも必ず拒否してください。

### 5. メール

パスワードリセットメールの送信方法を `MAIL_DRIVER` で選べます。

* `mail` … PHP の `mail()`
* `log` … `log/mail.log` に本文を出力（開発用）

開発時は `MAIL_DRIVER=log` にすると、リセット URL をログから確認できます。
本番では `mail` と `MAIL_FROM` を設定してください。

### 6. デバッグ

`APP_DEBUG=true` にすると画面にエラーを表示し、フッターにデバッグツールが出ます。
デバッグツールは **ローカルアクセス時のみ** 表示されます。

`ALLOW_DEBUG_LOGIN=true` を併せて設定した場合だけ、`debugLogin.php` によるユーザー切り替えが使えます。
本番では必ず `false` にしてください。

## Security - セキュリティ

今回の刷新で以下を修正しています。

* SQL インジェクション（LIMIT / OFFSET、識別子の検証、プリペアドステートメント徹底）
* XSS（すべての出力をエスケープ、JS の `.html()` を廃止）
* CSRF（全更新系フォーム / AJAX にトークン検証）
* 認可漏れ（ツイート編集・削除、画像アップロード、フォロー等）
* セッション固定（ログイン時のみ ID 再生成、HttpOnly / SameSite / Secure）
* アップロード（MIME・拡張子・サイズ検証、ランダムファイル名、PHP 実行禁止）
* パスワード（bcrypt、旧 MD5 はログイン成功時に自動移行）
* ログイン試行回数制限、パスワードリセットのトークン化
* 総当たり対策の永続化（Cookie を捨てても効くアカウント / IP 単位のレートリミッター、登録スパム対策）
* 部品ファイル（config.php・include 配下等）への直接アクセス拒否（どの Web サーバーでも成立）
* URL からの拡張子隠蔽（Cool URIs don't change / `X-Powered-By` の送出停止）
* デバッグログインの本番無効化・localhost 制限
* エラー詳細の本番非表示

## Note - 注意

* ゲストユーザーの初期パスワードは `hiwihi-guest` です。本番では変更してください。
* このアプリは練習用です。本格運用する場合は、メール到達性、監査ログ、IP 単位のレート制限、DB のバックアップ運用などを追加してください。

## License

These codes are licensed under CC0.

[![CC0](http://i.creativecommons.org/p/zero/1.0/88x31.png "CC0")](http://creativecommons.org/publicdomain/zero/1.0/deed.ja)
