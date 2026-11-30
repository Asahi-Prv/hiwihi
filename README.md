# ﾋｳｨｯﾋﾋｰ（hiwihi）

 PHP 8.5 + MariaDB で動く、練習用のミニ SNS です。
「Twitter のパチモノ」を合言葉に、投稿・リプライ・ふぁぼ・リツイート・フォローといった基本動作を、フレームワークを使わず PHP と JavaScript だけで実装しています。

- 本番 URL: <https://ce-ya.net/app/hiwihi>
- ソースコード: <https://github.com/ceya01/hiwihi>
- 制作後記: <https://ce-ya.net/hiwihi-postscript>
- ライセンス: [CC0 1.0](https://creativecommons.org/publicdomain/zero/1.0/deed.ja)

## 目次

- [主な機能](#主な機能)
- [必要環境](#必要環境)
- [クイックスタート](#クイックスタート)
- [設定](#設定)
- [ディレクトリ構成](#ディレクトリ構成)
- [URL 設計](#url-設計)
- [セキュリティ](#セキュリティ)
- [ドキュメント](#ドキュメント)
- [ライセンス](#ライセンス)

## 主な機能

| 分類 | 機能 |
|---|---|
| アカウント | 新規登録（メールアドレスは任意）、ログイン / ログアウト、ゲストログイン |
| ツイート | 投稿・編集・削除、140 文字制限、リプライ（返信） |
| プロフィール | ユーザー名・bio・アイコン画像のアップロード |
| タイムライン | 全体 / フォロー中 / ユーザー別、10 件ずつのもっと見る（AJAX） |
| 交流 | リプライ、ふぁぼ、リツイート、フォロー / フォロワー一覧 |
| プロフィール | ユーザー名・bio・アイコンの編集、ユーザーページ |
| パスワード | ログイン中の変更、リマインダー（30 分有効の 1 回限りトークン） |
| ゲスト | `guest01` 〜 `guest03` で登録なしに試用（初期パスワード `hiwihi-guest`） |

## 必要環境

- PHP 8.3 以上（開発・検証は 8.5.12）
- MySQL 5.7 以上 / MariaDB 10.2 以上
- mbstring 推奨（無くても動作）
- GD / exif 不要（アップロード検証は `getimagesize()` を使用）
- データベース文字コード: `utf8mb4`

## クイックスタート

```sh
# 1. 設定ファイル
cp .env.example .env
# .env の DB_* を環境に合わせて編集

# 2. データベース（新規）
mysql -u root -p -e "CREATE DATABASE hiwihi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -u root -p hiwihi < dbExport_hiwihi.sql

# 3. 開発サーバー（拡張子なし URL 対応）
php -S 127.0.0.1:8080 -t . router.php
```

<http://127.0.0.1:8080/> を開いてください。

### 既存 DB の更新

1. **必ずバックアップを取得**する
2. `dbExport_hiwihi.sql` のスキーマと差分を確認する
3. 必要な SQL を `dbExport_hiwihi.sql` から抜き出して **1 回だけ** 実行する（再実行するとインデックス重複で失敗）

過去のマイグレーションは `dbExport_hiwihi.sql` に取り込み済みのため、新規環境では個別実行不要です。DB ユーザーを最小権限にする場合は `dbExport_hiwihi.sql` ではなく migrations/2026_10_30_create_app_user.sql を参照してください。

### 書き込み権限

Web サーバー（または PHP プロセス）から次を書き込み可能にしてください。無い場合は自動作成を試みます。

| ディレクトリ | 用途 |
|---|---|
| `uploads/` | プロフィール画像 |
| `session/` | セッションファイル |
| `log/` | エラーログ・開発用メールログ |
| `data/` | レートリミッターのカウンタ |

## 設定

設定は `config.php` の既定値を `.env` または OS の環境変数で上書きします。
主なキーは次のとおりです。全キーと説明は [docs/SETUP.md](docs/SETUP.md) を参照してください。

| キー | 既定値 | 説明 |
|---|---|---|
| `APP_NAME` | `ﾋｳｨｯﾋﾋｰ` | 画面に出すサービス名 |
| `APP_DEBUG` | `false` | エラーを画面に出す。本番は必ず `false` |
| `APP_URL` | 空 | メール内リンクの絶対 URL（末尾スラッシュなし） |
| `DB_HOST` / `DB_NAME` / `DB_USERNAME` / `DB_PASSWORD` | ローカル開発向け | DB 接続情報 |
| `MAIL_DRIVER` | `log`（デバッグ時） / `mail` | `log` は `log/mail.log` に出力 |
| `ALLOW_DEBUG_LOGIN` | `false` | `debugLogin.php` を許可（localhost 限定） |
| `GA_MEASUREMENT_ID` | 空 | GA4 測定 ID。空ならタグを出さない |

## ディレクトリ構成

```text
SNS/
├── index.php / timeline.php / tweet.php / user.php / about.php   # 公開ページ
├── login.php / signup.php / logout.php / settings.php / pass_reminder.php / reset_password.php
├── config.php                 # 設定と .env ローダー
├── router.php                 # PHP ビルトインサーバー用ルーター
├── 404.php                    # 404 / 419 ページ
├── ajax/                      # JSON API エンドポイント
├── core/                      # 認証・DB・CSRF・レート制限などの基盤
├── include/                   # ヘッダー・フッター・共通部品
├── util/                      # Mailer / PDOWrapper / Validator
├── css/ js/ img/               # フロントエンド資産
├── data/ log/ session/ uploads/ # 実行時データ（Git 管理外）
├── migrations/                # 追加 SQL（任意）
├── dbExport_hiwihi.sql         # 完全スキーマ + 初期データ
└── docs/                      # 開発ドキュメント
```

## URL 設計

「Cool URIs dont change」に倣い、拡張子なし URL を第一等としています。
`.htaccess`（Apache）または `router.php`（PHP ビルトインサーバー）が `/login` を `/login.php` に内部解決します。旧 `.php` URL も引き続き 200 で応答します。

```text
/                 /about            /login
/signup           /timeline         /tweet?id=1
/user?u=guest02   /settings         /ajax/postTweet
```

## セキュリティ

- 全 SQL はプリペアドステートメント。`LIMIT` / `OFFSET` は整数化
- 全出力を `e()`（`htmlspecialchars` / ENT_QUOTES）でエスケープ
- 更新系フォーム / AJAX は CSRF トークン必須（不一致は 419）
- bcrypt パスワード、ログイン時のセッション ID 再生成
- 画像は MIME・拡張子・サイズ・解像度を検証し、ランダム名で保存。`uploads/` の PHP 実行を禁止
- アカウント単位 / IP 単位のファイルベースレートリミッター
- `core/` `include/` `util/` `data/` `log/` `session/` `config.php` などへの直接アクセスを 403
- 2026-10-30 の検査報告書: [SECURITY_REPORT_2026-10-30.md](SECURITY_REPORT_2026-10-30.md)

## ドキュメント

| ドキュメント | 内容 |
|---|---|
| [docs/README.md](docs/README.md) | ドキュメント一覧と読み方 |
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | リクエスト処理・レイヤー・主要クラス |
| [docs/DATABASE.md](docs/DATABASE.md) | テーブル定義・インデックス・ER 図 |
| [docs/AJAX_API.md](docs/AJAX_API.md) | AJAX エンドポイント仕様 |
| [docs/SETUP.md](docs/SETUP.md) | 環境変数・開発手順・トラブルシュート |
| [docs/SECURITY.md](docs/SECURITY.md) | セキュリティ方針とチェックリスト |
| [SECURITY_REPORT_2026-10-30.md](SECURITY_REPORT_2026-10-30.md) | 脆弱性検査報告書（2026-10-30） |

## ライセンス

CC0 1.0（パブリックドメイン）。
