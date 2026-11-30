# セキュリティ設計

最終更新: 2026-11-30
過去の検査結果: [../SECURITY_REPORT_2026-10-30.md](../SECURITY_REPORT_2026-10-30.md)

## 防御の多層構造

| 層 | 実装 | 対象 |
|---|---|---|
| 出力 | `e()`（`htmlspecialchars` ENT_QUOTES / ENT_SUBSTITUTE） | XSS・属性脱出 |
| SQL | PDO ネイティブプリペアド + 識別子検証 | SQL インジェクション |
| 状態変更 | `Csrf::requireValid()` / `ajaxRequireCsrf()` | CSRF |
| 認証 | `Auth` + ログイン時の `session_regenerate_id(true)` | セッション固定 |
| 認可 | 各操作で `user_id` と所有者を比較 | IDOR |
| 大量実行 | `RateLimiter`（セッション） + `FileRateLimiter`（アカウント / IP） | 総当たり・スパム |
| アップロード | `getimagesize` + MIME 許可リスト + ランダム名 + PHP 実行禁止 | Web シェル混入 |
| ファイル公開 | `.htaccess` + 各 PHP の直接実行ガード + `router.php` | 機密ファイル閲覧 |
| ヘッダー | CSP / nosniff / SAMEORIGIN / Referrer-Policy / Permissions-Policy / HSTS | クリックジャッキング等 |
| エラー | 本番は詳細非表示、`dlog()` に集約 | 情報漏えい |

## 実装ルール

### XSS

- PHP テンプレートの動的出力はすべて `e()` / `echoFieldErrors()` 経由
- JSON に入れる HTML（`renderTweet()`）も内部で `e()` 済み
- フロントで `document.write` / `innerHTML` に生データを渡さない
- CSP の `script-src` に `'unsafe-inline'` を含む（GA / jQuery 設定のため）。インライン script を増やす場合は注意

### SQL

- `PDOWrapper::query()` は必ずプレースホルダを使う
- `insert()` / `update()` のテーブル・カラム名は `[A-Za-z_][A-Za-z0-9_]*` のみ
- LIMIT / OFFSET は `PDOWrapper::limitOffset()` か `min/max` で整数化
- テーブル名・カラム名をユーザー入力から組み立てない

### CSRF

- 通常フォーム: `<?php echo Csrf::field(); ?>`
- AJAX: `js/common.js` が `X-CSRF-Token` を自動付与
- 不一致は 419。`404.php` が 419 表示も兼ねる
- GET で状態を変更しない

### 認証 / セッション

- `session.use_strict_mode=1`、HttpOnly / SameSite=Lax / HTTPS 時 Secure
- ログイン成功時・パスワード変更時に ID 再生成
- ゲストは `char_id` の完全一致を PHP 側で追加確認
- `Auth::user()` のキャッシュは更新操作後に `Auth::refresh()`

### レート制限

| 操作 | セッション | アカウント | IP |
|---|---|---|---|
| ログイン | 5 / 15 分 | 5 / 15 分 | 30 / 15 分 |
| 新規登録 | - | - | 5 / 1 時間 |
| リマインダー | - | - | 10 / 15 分 |
| 設定の現パスワード | 5 / 15 分 | - | 20 / 15 分 |

`FileRateLimiter` は `data/ratelimit/` に SHA-256 名で保存し、`flock(LOCK_EX)` で直列化、確率的 GC を行います。リバースプロキシ配下では `REMOTE_ADDR` がプロキシになる点に注意してください。

### アップロード

- 5MB / 8,000px / 4,000 万画素 / JPEG・PNG・GIF・WebP のみ
- 保存名は `bin2hex(random_bytes(16))` + 正規拡張子
- `uploads/.htaccess` で PHP 実行禁止。Apache 以外では同等設定を追加
- 旧アイコンはランダム名形式のときだけ削除（誤削除防止）

### ファイル公開

| パス | 403 の方法 |
|---|---|
| `core/` `include/` `util/` `data/` `log/` `session/` `wf/` | `.htaccess` / `router.php` / nginx |
| `config.php` `router.php` | 同上 |
| `*.sql` `*.md` `*.log` `.env*` | `.htaccess` / `router.php` / nginx |
| PHP 部品単体 | `get_included_files() === 1` ガード |

## セキュリティチェックリスト（変更時）

- [ ] 新しい出力を `e()` で囲んだ
- [ ] 新しい SQL がプレースホルダを使っている
- [ ] 状態変更 POST に CSRF 検証がある
- [ ] 所有者チェックを入れた（編集・削除・画像）
- [ ] エラー詳細を本番で出していない
- [ ] 新しいディレクトリ / ファイルを Web 公開してよいか確認した
- [ ] レート制限が必要な操作に `FileRateLimiter` を付けた
- [ ] フロントの新しい `innerHTML` に生データを入れていない

## 既知の設計判断

- `isUserPage()` は Referer を見る後方互換関数。表示分岐専用で、認可には使わない
- MD5 パスワードは移行期間のみ許容。ログイン / 設定変更時に bcrypt へ置換
- CSP に `'unsafe-inline'` を含むため、XSS 時の悪用余地をゼロにはできない。DOM 操作は `text()` を優先
- `Server` ヘッダーはアプリではなく Web サーバー設定に依存（`ServerTokens Prod` / `server_tokens off`）
- リバースプロキシの `X-Forwarded-For` は現状解決しない。導入時は信頼プロキシのみに限定

## インシデント時の確認先

1. `log/YYYY-MM-DD.log`（`dlog` の出力）
2. Web サーバーのアクセス / エラーログ
3. `data/ratelimit/`（誤ロックの解除）
4. `uploads/`（不審ファイル名・PHP 混入）
5. `password_reset`（未使用・期限切れトークン）
