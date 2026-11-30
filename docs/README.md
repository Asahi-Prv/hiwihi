# ドキュメント

ﾋｳｨｯﾋﾋｰ（hiwihi）の開発者向けドキュメントです。
「まず読むもの」から目的別に辿れるように整理しています。

## はじめての開発

| 順序 | ドキュメント | 内容 |
|---|---|---|
| 1 | [../README.md](../README.md) | サービス概要・必要環境・最短の起動手順 |
| 2 | [SETUP.md](SETUP.md) | 環境変数・DB・メール・ローカル起動・トラブルシュート |
| 3 | [ARCHITECTURE.md](ARCHITECTURE.md) | リクエストの流れ・レイヤー・主要クラス |

## 目的別

| 目的 | ドキュメント |
|---|---|
| 画面を追加・修正する | [ARCHITECTURE.md](ARCHITECTURE.md) の「ページ追加手順」 |
| DB を変更する | [DATABASE.md](DATABASE.md) |
| AJAX / JSON を触る | [AJAX_API.md](AJAX_API.md) |
| セキュリティ要件を確認する | [SECURITY.md](SECURITY.md) |
| 過去の検査結果を読む | [../SECURITY_REPORT_2026-10-30.md](../SECURITY_REPORT_2026-10-30.md) |

## 現行仕様の要約

- 実行環境: PHP 8.3+ / MariaDB 10.2+（utf8mb4）
- 画面: サーバーサイド PHP テンプレート + jQuery 3.7
- 認証: セッション（DB ではなく `session/` のファイル保存）
- 認可: 各ページ / AJAX の先頭で `Auth` と所有者チェック
- 更新系: CSRF トークン必須（POST の `_token` または `X-CSRF-Token`）
- URL: 拡張子なしが正（`/login`）。`.php` 付きも後方互換で有効
- DB アクセス: `PDOWrapper` 経由。識別子は ASCII のみ、LIMIT / OFFSET は整数化
- 公開ディレクトリ外のデータ: `core/` `include/` `util/` `data/` `log/` `session/` は 403

## ドキュメントの更新ルール

- 画面・API・テーブルを追加したら、対応するドキュメントに同じ変更を入れる
- 環境変数を追加したら [SETUP.md](SETUP.md) の一覧と `.env.example` を同時に更新する
- セキュリティ判断を変えたら [SECURITY.md](SECURITY.md) のチェックリストを更新する
- 日付入りの報告書は書き換えず、新しい報告書を追加する
