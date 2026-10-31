# 脆弱性検査報告書

| 項目 | 内容 |
|---|---|
| 対象 | hiwihi（PHP 8.5 + MariaDB のミニSNS） |
| 検査日 | **2026-10-30** |
| 検査方法 | 静的コードレビュー + 実環境での動的攻撃テスト（ブラックボックス） + 負荷テスト |
| 検査環境 | Windows / PHP 8.5.12（E_ALL + エラーハンドラで警告も例外化）/ MariaDB 10.11.8（ローカル・テスト用に新規構築）/ `APP_DEBUG=true` |
| 総合評価 | **高リスク1件を発見・修正済み。** その他の主要攻撃カテゴリ（XSS / SQLi / CSRF / セッション / アップロード / IDOR）は実証済みの堅牢な実装 |

---

## 1. サマリー

コードレビューおよび実機攻撃テストの結果、**悪用可能な脆弱性を1件発見し、修正を実装・検証しました**。

- **[F-1]（重要度：高）ログイン総当たり制限がセッション単位のため、Cookie を捨てることで無制限に試行可能** → ファイルベースの永続レートリミッター（アカウント単位 + IP単位）を新設して修正。修正後、別セッション6回目の試行が確実にロックされることを実機で確認。

デバッグモードのエラー確認では、**全ページ・全AJAXエンドポイントで PHP のエラー/警告/非推奨通知は 0 件**でした（後述 §5）。

---

## 2. 発見・修正した脆弱性

### F-1: ログイン総当たり（Brute Force）制限のバイパス 【高・修正済み】

- **発生源**： `core/RateLimiter.php` はカウンタを `$_SESSION` に保存する設計。クラス内コメントにも「Cookie を消せば回避できる」と記載があり、`login.php`（他 `settings.php` / `pass_reminder.php`）で単独使用されていた。
- **実証**： `guest02` に対し**毎回新しいセッション**で誤パスワードを送信 → 6回目以降も「試行回数が多すぎます」が表示されず**通常の誤りメッセージが返り続ける**（＝無制限にパスワード総当たり可能）ことを確認。
- **影響**： 攻撃者は任意アカウントのパスワードをオフライン制限なしに試行できる。bcrypt（cost 12 相当）により現実的には時間がかかるが、制限が機能しないことは認証の根本的な弱さ。
- **修正**（2026-10-30 実装）:
  - 新規 `core/FileRateLimiter.php`： `data/ratelimit/` に SHA-256 のファイル名でカウンタを JSON 保存、`flock(LOCK_EX)` で競合直列化、確率的GC付き。API は既存 `RateLimiter` と同一。
  - `login.php`: セッション制限に加え、**アカウント単位**（5回/15分・ロック15分）と **IP単位**（30回/15分）の永続制限を追加。ログイン成功時はアカウント単位カウンタをクリア（被害者自身の再ログインを妨げない）。
  - `pass_reminder.php`: IP単位 10回/15分（メール爆撃対策）。
  - `settings.php`: 現パスワード検証失敗に IP単位 20回/15分。
  - `config.php`: 上限値の定数を追加。`data/` を `.gitignore` 対象化し、`data/.htaccess` でWeb公開を拒否。
- **修正後の検証**： 5回失敗後、**別の新セッション6回目でロック表示**になることを確認（attempt 6: `locked=True`）。同一IPの別アカウント（tester01）の正常ログインは継続して成功。カウンタファイルの生成も確認。

### F-2: `.env.example` の文字化けと誤った変数名 【低・修正済み】

- `.env.example` が破損エンコーディングで、かつ `EMAIL_DRIVER`（実装は `MAIL_DRIVER` を読む）と不一致 → 開発者がそのままコピーすると `mail()` ドライバで起動し、開発環境でリセットメールが出ない等の混乱を招く。日本語コメントも復元して書き直し。

---

## 3. 攻撃テスト結果（実機検証）

いずれも `APP_DEBUG=true` の実環境に対して実施。

| # | 攻撃カテゴリ | 手法（例） | 結果 |
|---|---|---|---|
| 1 | 反射・格納型 XSS | ツイート/名前/bio に `<script>`, `<img onerror>`, `<svg onload>`, 属性脱出 `" onmouseover=` | **防御済み**。全出力が `e()`（`htmlspecialchars` ENT_QUOTES）でエスケープ。生の注入なし |
| 2 | SQLインジェクション | login_id に `' OR '1'='1' -- `, `admin'#`, `' UNION SELECT…`。各種 id パラメータ | **防御済み**。全クエリがプリペアドステートメント。テーブル/カラムは識別子検証、LIMIT/OFFSET は整数化（`PDOWrapper`） |
| 3 | CSRF | トークン無しで postTweet / deleteTweet / follow / signup / settings / logout | **防御済み**。全ての状態変更 POST で 419 応答 |
| 4 | セッション固定 | 固定ID Cookie を仕込んでログイン | **防御済み**。`use_strict_mode=1` で固定ID拒否、ログイン時に `session_regenerate_id(true)` で再生成を確認 |
| 5 | IDOR / 権限チェック | 他人のツイートを edit/delete（`editTweet id=2`） | **防御済み**。403（自分のツイートのみ） |
| 6 | ファイルアップロード攻撃 | PHPコード混入GIF、拡張子偽装テキスト、6MB超過 | **防御済み**。`getimagesize` + MIME許可リスト + ランダム32hexファイル名 + 5MB/解像度上限 + `uploads/.htaccess` で PHP 実行禁止 |
| 7 | 不正UTF-8 | 生バイト `A\xFF\xFEB` を投稿 | **防御済み**。Validator が422で拒否（PHP入力フィルタ経由でも `??abc` に正規化され安全に格納） |
| 8 | アカウント列挙 | ログイン失敗メッセージ、リマインダー応答の差分 | **防御済み**。共通メッセージ。リマインダーは存在有無で同一応答 |
| 9 | 予約ID/重複/NULLバイト | `admin`, `guest01`, 重複email, `abc\0def` | **防御済み**。全て拒否 |
| 10 | 機密ファイル直アクセス | `/.env`, `/migrations/*.sql`, `/core/*`, `/include/*` | **Apache では防御済み**（`.htaccess` で deny）。※非Apacheは §7 参照 |
| 11 | デバッグ機能の悪用 | `debugLogin.php`（uid指定で任意ユーザーに成り代わり） | **防御済み**。`IS_DEBUG && ALLOW_DEBUG_LOGIN && ローカル接続 && POST+CSRF` の全条件が必要 |
| 12 | オープンリダイレクト | リダイレクト先をパラメータで制御する箇所 | **存在しない**（リダイレクト先はすべて固定文字列） |
| 13 | 総当たり | セッション張替え + 誤パスワード連続送信 | **脆弱 → 修正済み（F-1）** |

---

## 4. コードレビューで理論上指摘できるが、現状は問題としない点

1. **`isUserPage()` が Referer を見る**（`functions.php`）— 表示分岐のみに使用され、権限判断には使われていないため低リスク。将来的に権限判断へ使う場合は廃止すべき。
2. **MD5 ハッシュからの移行パス**（`Auth.php`）— 旧データ資産の移行用途。新規登録はすべて bcrypt。移行完了後に削除推奨。
3. **`Users` テーブルの残骸**（`dbExport_hiwihi.sql` に `user` と `users` が併存）— 未使用テーブルの削除推奨。
4. **ゲストログインの `g` パラメータ**— 1〜3 の範囲外は拒否、かつ POST+CSRF 必須のため問題なし。

---

## 5. デバッグモードのエラー確認（本日追加依頼分）

- 全14ページ × GET、全AJAXエンドポイント × 正常/異常系合わせて 40 余りを `APP_DEBUG=true`・`error_reporting(E_ALL)`・警告→例外変換ハンドラ環境で実行。
- **結果： PHP の Fatal / Warning / Deprecated / Notice は 0 件。** サーバーログにも 0 件。
- デバッグフッター（`footer_debug.php`）は `IS_DEBUG && ローカル接続` のみ出力。`$_POST` / `$_SESSION` / `$_COOKIE` / `$_SERVER` の dump は `debug_redact()` により pass / token / cookie / session キーが `[REDACTED]` 表示になることを確認（漏えいなし）。
- `APP_DEBUG=false` に切り替えるとフッターと dump が消えること（本番同等）を確認後、設定を復元。
- 修正コード（F-1）追加後も回帰スイープでエラー 0 件を再確認。

---

## 6. 負荷テスト

> 「サービスへのアクセス集中など高負荷に対する検査も必要か？」→ **本番公開するなら必要です。** 今回は恒常環境のローカルで軽負荷の健全性確認を実施しました。

| 項目 | 条件 | 結果 |
|---|---|---|
| GET 負荷 | `timeline.php` 200 リクエスト / 同時10 | **失敗 0**。p50=80ms / p95=136ms / 約120〜140 req/s（ビルトインサーバー+ローカルDB） |
| 同時書き込み | `postTweet` 20 件同時投稿 | **20/20 成功**。ID 採番の重複・デッドロック・ファイルロック競合なし |

**本番に向けた推奨**（未実施・未修正の範囲）:
- 実運用想定の継続負荷試験（k6 / ApacheBench 等）を本番同等構成で実施する。
- セッションが `session/` 以下のファイル保存のため、高負荷時は OPcache 有効化・PHP-FPM ワーカー数の適正化・GC(`gc_maxlifetime`) のチューニングを行う。
- セッション保存とレート制限カウンタは将来 Redis 等への差し替えを想定した構造（既存クラスの API はそのまま使える）。
- タイムラインは UNION + 相関サブクエリ集計のため、投稿数が数十万件規模になったら EXPLAIN でインデックス確認を推奨。

---

## 7. 運用上の注意（コード外の設定）

1. **Apache 以外でホストする場合**、`.htaccess` が効かないため、`/.env` `/log/` `/data/` `/core/` `/include/` `/migrations/` への deny と `uploads/` の PHP 実行禁止を Web サーバー側で再現すること（nginx の location 設定等）。
2. リバースプロキシ配下では `REMOTE_ADDR` がプロキシになるため、F-1 の IP単位制限とログの出典が変わる。信頼できるプロキシのみ `X-Forwarded-For` を解決する実装にする場合は注意して導入すること。
3. 本番では `APP_DEBUG=false`、`ALLOW_DEBUG_LOGIN=false`、DB 接続ユーザーは最小権限（現在の開発設定は root）にすること。
4. 本検査で使用した `.env`（APP_DEBUG=true）とテスト用アカウント（tester01 / edgecase01 / load-test ツイート等）は開発用のため、本番環境には持ち込まないこと。

---

## 8. 変更ファイル一覧（2026-10-30 の修正）

| ファイル | 変更 |
|---|---|
| `core/FileRateLimiter.php` | **新規**。ファイルベース永続レートリミッター（flock 排他・GC 付き） |
| `login.php` | アカウント単位 + IP単位の永続制限を追加。成功時にアカウント単位カウンタをクリア |
| `pass_reminder.php` | IP単位の永続制限（メール爆撃対策）を追加 |
| `settings.php` | 現パスワード検証に IP単位の永続制限を追加 |
| `config.php` | `LOGIN_ACCOUNT_MAX_ATTEMPTS` / `LOGIN_IP_MAX_ATTEMPTS` / `PASSWORD_RESET_IP_MAX_ATTEMPTS` / `SETTINGS_PASSWORD_IP_MAX_ATTEMPTS` を追加 |
| `.env.example` | 文字化け修復・`EMAIL_DRIVER` → `MAIL_DRIVER` に統一 |
| `.gitignore` / `data/.htaccess` / `data/ratelimit/.gitignore` | `data/`（レート制限カウンタ）をバージョン管理外・Web非公開化 |

---

## 9. 検証に使用した主なテスト（再現手順の要点）

1. 標準フロー: signup → login → timeline → 投稿 → 編集/削除 → ふぁぼ/RT/フォロー → profileEdit → アイコンアップロード → settings パスワード変更 → pass_reminder（log/mail.log でリンク確認）→ reset_password（1回限りトークン、再利用拒否）→ logout。
2. 攻撃テスト: §3 の表のとおり（PowerShell + curl で生バイト/マルチパートも送信）。
3. 負荷テスト: RunspacePool による同時リクエスト（§6 のとおり）。
4. F-1 再現・修正確認: 別セッション連続誤ログイン → 6回目でロック（修正前は通過、修正後は `locked=True`）。
5. F-3 確認: include 配下 14 ファイルへの直接 GET → 403。通常ページは 200 維持。
6. F-4 確認: 同一 IP で連続 6 回のサインアップ → 6 回目のみスロットル。
7. 競合確認: 同一ユーザー×同一ツイートで 16 同時ふぁぼ/RT → 重複行 0。
8. F-5 確認: 最小権限ユーザーへ .env を切替 → リグレッション全通過。
9. URL 変更確認: 拡張子なし 12 ページ・AJAX 7 種 → 200。旧 .php URL も 200。機密 11 パス → 403。未知パス → 404。

---

## 10. 追加修正（2026-10-30 続行分）

初回報告後、§4 / §7 に挙げた残課題のうちコード側で対処可能なものを追加修正した。

### F-3: ライブラリ部品ファイルへの直接アクセス 【中・修正済み】

- **実証**: `include/footer_debug.php` / `include/guestLogin_box.php` / `include/footer.php` への直接 GET が **500**（未定義クラス・未定義定数で fatal。デバッグモードではパスとスタックトレースが表示される）。また `include/header.php` が単独で HTML を生成し CSRF トークンを発行、`include/about_text.php` が本文を単独出力した。
- **背景**: Apache では `include/.htaccess` で拒否されるが、nginx 等では設定次第で透過してしまう。
- **修正**: `config.php` と `include/` 配下 12 ファイルすべての先頭に直接実行ガードを追加（`get_included_files()` が自身のみなら 403 で終了）。Web サーバーの種類に依存しない防御。
- **検証**: 14 ファイルすべて直接アクセス → **403**。通常ページ（7ページ）→ 200 のまま回帰通過。

### F-4: 新規登録の無制限実行（スパム登録・ID列挙補助） 【中・修正済み】

- **修正**: `signup.php` に IP 単位の永続レート制限（**5 件/時間**、`FileRateLimiter`）を追加。CSRF 検証後・バリデーション前に消費するため、成功/失敗を問わず連打は抑制される。定数 `SIGNUP_IP_MAX_ATTEMPTS` を `config.php` に追加。
- **検証**: 同一 IP から 6 回連続登録 → 1〜5 回目は作成、**6 回目はスロットルメッセージで拒否**（DB にも 5 件のみ作成）を確認。テスト用データは検証後に削除。

### F-5: DB 接続が root 【運用・テンプレート提供】

- `migrations/2026_10_30_create_app_user.sql` を新設（SELECT/INSERT/UPDATE/DELETE のみの `hiwihi_app` ユーザー作成テンプレート）。`.env.example` にも案内を追記。
- **検証**: ローカル MariaDB に同ユーザーを作成し、`.env` を切替えてリグレッションスイープ全実行 → **DML 権限のみで全機能が動作することを確認**（signup/login/投稿/編集/削除/ふぁぼ/RT/フォロー/設定変更等）。

### 同時実行（競合）検証 — 問題なし

- 同一ユーザー・同一ツイートに対し **16 件の同時ふぁぼ / 16 件の同時リツイート**を実行 → 全て 200、例外・500 なし。
- 不変条件「(user_id, tweet_id) ごとに最大 1 行」を favorite / retweet / follow 全テーブルで確認（重複グループ 0）。ユニークキー `uq_favorite_user_tweet` 等がスキーマに存在し、トグル実装（DELETE → INSERT、重複時は現状を返す）と組み合わさって競合安全であることを実証。
- 最終行数が 0（偶数回トグルで戻る）になるのはトグルの正しい意味論であり不具合ではない。

### 追加修正後の全体回帰

- 全ページ × GET（14）＋AJAX（8 シナリオ）＋負荷（GET 200/同時10）を再実行 → PHP エラー 0 件、失敗 0。

### 本節の変更ファイル

| ファイル | 変更 |
|---|---|
| `config.php` / `include/` 配下 12 ファイル | 直接実行ガード（403）を追加 |
| `signup.php` | IP 単位レート制限（5 件/時間）を追加 |
| `config.php` | `SIGNUP_IP_MAX_ATTEMPTS` を追加 |
| `migrations/2026_10_30_create_app_user.sql` | **新規**。最小権限ユーザー作成テンプレート |
| `.env.example` | DB ユーザーの案内コメントを追記 |

---

## 11. URL 設計の変更: 拡張子の隠蔽（2026-10-30）

Tim Berners-Lee "Cool URIs don't change"（1998）に倣い、**拡張子なし URL を第一等**としつつ、既存の `.php` URL を壊さない方針で実装した。副次的効果として、URL からサーバー技術（PHP）が見えなくなる。

### 設計方針

1. **新 URL**: `/login` `/timeline` `/tweet?id=1` `/user?u=guest02` `/ajax/postTweet`
2. **旧 URL は変えない**: `/login.php` 等も引き続き 200 で応答（ブックマーク・検索インデックスを壊さない）
3. **生成側の統一**: アプリが生成する全リンク・リダイレクト・AJAX 呼び出しを拡張子なしに変更。`redirect()` は中央で `.php` を剥離するため、将来の呼び出し漏れも強制的に新 URL 側へ倒れる
4. **インフラ隠匿**: `X-Powered-By` ヘッダーの送出を停止（`header_remove` + `.htaccess` で `expose_php Off`）

### 実装

| ファイル | 内容 |
|---|---|
| `router.php` | **新規**。PHP ビルトインサーバー用ルーター。拡張子なし→`.php` の解決、機密パス（core/include/util/data/log/session/migrations/config/router）の 403、静的拡張子ホワイトリスト外（`.sql`/`.md`/`.log`/`.ini` 等）の 403、未知パスはアプリの 404 ページ |
| `.htaccess` | `mod_rewrite` で拡張子なし → `.php` の内部解決（ファイルが実在する場合のみ）。`expose_php Off`。既存 URL は透過 |
| `util/.htaccess` | **新規**。util/ の直接アクセス拒否（core/include と同様） |
| `core/functions.php` | `redirect()` が `.php` を剥離 / `echoHeaderLink()` を拡張子なし出力に / `baseUrl()` を拡張子なし `SCRIPT_NAME` に対応 |
| `include/importCore.php` | `header_remove('X-Powered-By')` を追加 |
| `pass_reminder.php` | リセットメールの URL を `/reset_password?token=...` に変更 |
| テンプレート / JS | 全リンク・フォーム action・AJAX URL（計 40 箇所超）を拡張子なしに統一 |

### 検証結果（実機）

| テスト | 結果 |
|---|---|
| 拡張子なし 12 ページ（`/login` `/timeline` `/tweet?id=1` 等） | 200 |
| AJAX 拡張子なし（`/ajax/postTweet` 等 8 種） | 200 / 想定どおりの 422・404 |
| 旧 `.php` URL（`/login.php` `/tweet.php?id=1` 等） | **200（変らず有効）** |
| 機密パス 11 種（core / include / util / data / log / migrations / config.php / router.php / .sql / .md / .env*） | **403** |
| 未知パス `/nonexistent` | 404（アプリの 404 ページ） |
| 静的アセット（css / js / img / uploads の画像） | 200 |
| リセットメールの URL | `http://127.0.0.1:8080/reset_password?token=...`（ベースパスの崩れなし）を確認し、トークンから実際に再設定→新パスワードでログイン成功（302 → `/timeline`） |
| `X-Powered-By` ヘッダー | **送出されない**ことを確認 |
| リグレッション（12 ページ + AJAX 8 + 404） | **失敗 0** |

### 運用上の注意

- **nginx 等で公開する場合**: `try_files $uri $uri/ $uri.php?$query_string;` 相当の設定と、機密ディレクトリ（core / include / util / data / log / session / migrations / *.sql / *.md / *.env*）の deny を設定すること。
- `Server:` ヘッダーは Web サーバー本体の設定に依存する（Apache なら `ServerTokens Prod`、nginx なら `server_tokens off;`）。
- サブディレクトリ設置の場合、`.htaccess` の `ErrorDocument` パスと `RewriteBase` を設置パスに合わせて調整すること（`APP_URL` を設定すればリセットメール等は影響なし）。
- 旧 `.php` URL は 301 リダイレクトで新 URL に正規化することも可能だが、本実装では「URL を変えない」原則を優先し両対応としている。SEO 上の正規化が必要になった時点で 301 を追加できる。

---

以上。
