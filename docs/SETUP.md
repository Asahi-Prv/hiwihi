# セットアップ / 開発ガイド

## 必要環境

| 項目 | 要件 |
|---|---|
| PHP | 8.3 以上（8.5 系で検証済み） |
| DB | MySQL 5.7+ / MariaDB 10.2+ |
| 拡張 | pdo_mysql 必須 / mbstring 推奨 / fileinfo・gd 不要 |
| Web サーバー | Apache（mod_rewrite）または PHP ビルトインサーバー。nginx は後述の設定を追加 |

## 手順

### 1. 設定ファイル

```sh
cp .env.example .env
```

最低限 `DB_*` を環境に合わせます。`APP_URL` はパスワード再設定メールのリンクに使うため、公開 URL が決まったら必ず設定してください（末尾スラッシュなし）。

### 2. データベース

新規作成:

```sh
mysql -u root -p -e "CREATE DATABASE hiwihi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -u root -p hiwihi < dbExport_hiwihi.sql
```

既存 DB の更新:

1. バックアップ
2. `dbExport_hiwihi.sql` と現行スキーマの差分を確認
3. 差分 SQL を 1 回だけ実行（インデックス重複に注意）

### 3. 権限

```sh
chmod -R 775 uploads session log data
```

Windows では `IIS_IUSRS` など PHP 実行ユーザーに変更権限を付与します。

### 4. 起動

```sh
# ビルトインサーバー（router.php が拡張子なし URL と機密パス拒否を担当）
php -S 127.0.0.1:8080 -t . router.php
```

Apache の場合は DocumentRoot をこのディレクトリにし、`AllowOverride All` を有効化してください。

### 5. メール

開発時は `MAIL_DRIVER=log`。`pass_reminder` 実行後に `log/mail.log` の URL を開きます。本番は `mail` と `MAIL_FROM` を設定してください。

## 環境変数

| キー | 既定 | 説明 |
|---|---|---|
| `APP_NAME` | `ﾋｳｨｯﾋﾋｰ` | 画面・メールに出す名称 |
| `APP_DEBUG` | `false` | エラー詳細の画面表示。本番は false |
| `APP_LOG` | `APP_DEBUG` と同じ | `log/` へのアプリログ出力 |
| `APP_TIMEZONE` | `Asia/Tokyo` | アプリ / DB セッションの TZ |
| `APP_URL` | 空 | 絶対 URL の基点。空ならリクエストから推定 |
| `DB_TYPE` | `mysql` | 現状 `mysql` のみ対応 |
| `DB_HOST` / `DB_PORT` | `localhost` / `3306` | DB 接続先 |
| `DB_NAME` | `hiwihi` | DB 名 |
| `DB_USERNAME` / `DB_PASSWORD` | `root` / 空 | 本番は最小権限ユーザー |
| `MAIL_DRIVER` | デバッグ時 `log` / 本番 `mail` | メール送信方法 |
| `MAIL_FROM` / `MAIL_FROM_NAME` | `no-reply@hiwihi.local` | 送信元 |
| `ALLOW_DEBUG_LOGIN` | `false` | `debugLogin.php` の許可。localhost 限定 |
| `GA_MEASUREMENT_ID` | 空 | GA4 測定 ID。空なら出力しない |

セッション寿命・試行回数・文字数上限は `config.php` の定数です。環境変数では変えられません。

| 定数 | 既定 | 用途 |
|---|---|---|
| `SESSION_LIFETIME` | 30 日 | 通常会員 |
| `SESSION_GUEST_LIFETIME` | 1 日 | ゲスト |
| `LOGIN_MAX_ATTEMPTS` | 5 / 15 分 | セッション単位のログイン制限 |
| `LOGIN_ACCOUNT_MAX_ATTEMPTS` | 5 / 15 分 | アカウント単位（Cookie 削除に強い） |
| `LOGIN_IP_MAX_ATTEMPTS` | 30 / 15 分 | IP 単位 |
| `SIGNUP_IP_MAX_ATTEMPTS` | 5 / 1 時間 | 登録スパム対策 |
| `PASSWORD_RESET_IP_MAX_ATTEMPTS` | 10 / 15 分 | リマインダー爆撃対策 |
| `TWEET_MAX_LENGTH` | 140 | 本文 |
| `UPLOAD_MAX_BYTES` | 5MB | アイコン |

## 本番チェックリスト

- [ ] `APP_DEBUG=false`
- [ ] `ALLOW_DEBUG_LOGIN=false`
- [ ] `APP_URL` を実 URL に設定
- [ ] DB ユーザーを `SELECT/INSERT/UPDATE/DELETE` のみに制限（`dbExport_hiwihi.sql` ではなく `2026_10_30_create_app_user.sql`）
- [ ] `uploads/` で PHP 実行禁止
- [ ] `../.env` `log/` `session/` `data/` `core/` `include/` `util/` `config.php` `router.php` `*.sql` `*.md` を Web サーバーで deny
- [ ] `Server` / `X-Powered-By` の隠匿
- [ ] HTTPS 化（HSTS は `isHttps()` 時のみ送信）
- [ ] ゲスト 3 名のパスワード変更または無効化
- [ ] DB / `uploads/` のバックアップ運用

## Apache 以外の設定例（nginx）

```nginx
server {
    root /var/www/hiwihi;
    index index.php;

    # 拡張子なし URL
    location / {
        try_files $uri $uri/ $uri.php?$query_string;
    }

    # 機密パス
    location ~ ^/(core|include|util|data|log|session|wf)/ { deny all; }
    location ~ ^/(config|router)\.php$              { deny all; }
    location ~* \.(env|sql|md|log|ini)$            { deny all; }
    location ~ /\.                                 { deny all; }

    # アップロード先で PHP を実行しない
    location /uploads/ {
        location ~ \.php$ { return 403; }
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.5-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }
}
```

## トラブルシュート

| 症状 | 確認事項 |
|---|---|
| `/login` が 404 | `mod_rewrite` 無効、`AllowOverride None`、`router.php` 未指定のいずれか |
| 真っ白 / 500 | `APP_DEBUG=true` で原因表示。`log/` の権限も確認 |
| DB 接続失敗 | `DB_*`、MariaDB 起動、`pdo_mysql` 有効化。`DBConnector` は例外を丸めるため `log/` を見る |
| アイコンが出ない | `uploads/` の書き込み権限、ファイル名形式（32〜64 hex + 画像拡張子） |
| ログインできない | 5 回失敗で 15 分ロック。`data/ratelimit/` の該当ファイルを削除すると即時解除 |
| リセットメールが来ない | `MAIL_DRIVER=log` なら `log/mail.log`。`mail` なら MTA ログ |
| セッションが切れる | `session/` の書き込み権限、`session.gc_maxlifetime` |
| CSS が崩れる | サブディレクトリ設置時に `APP_URL` と `nginx try_files` / `RewriteBase` を確認 |

## 開発時の規約

- `declare(strict_types=1)` を全 PHP ファイル先頭に置く
- 出力は必ず `e()` を通す。URL は拡張子なし
- 新規 include は直接アクセスガードを付ける
- 新しい SQL は `PDOWrapper` の `insert/update/fetch/fetchAll` を使う。文字列連結で LIMIT を作らない
- フロントは `showToast()` を共通利用する
