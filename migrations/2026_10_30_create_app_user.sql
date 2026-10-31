-- ============================================================
-- hiwihi 最小権限アプリユーザー作成テンプレート（2026-10-30）
--
-- 本番では root をアプリの接続ユーザーに使わないこと。
-- 以下の <APP_PASSWORD> を強力なパスワードに置き換えて 1 回実行し、
-- .env の DB_USERNAME / DB_PASSWORD に反映してください。
--
-- 権限は SELECT / INSERT / UPDATE / DELETE のみ。
-- アプリは DDL（CREATE / ALTER）も特権（GRANT / FILE など）も不要です。
-- ============================================================

CREATE USER IF NOT EXISTS 'hiwihi_app'@'localhost' IDENTIFIED BY '<APP_PASSWORD>';
CREATE USER IF NOT EXISTS 'hiwihi_app'@'127.0.0.1' IDENTIFIED BY '<APP_PASSWORD>';

GRANT SELECT, INSERT, UPDATE, DELETE ON `hiwihi`.* TO 'hiwihi_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON `hiwihi`.* TO 'hiwihi_app'@'127.0.0.1';

FLUSH PRIVILEGES;

-- 動作確認（パスワードを置き換えて実行）:
--   mysql -h 127.0.0.1 -u hiwihi_app -p hiwihi -e "SELECT COUNT(*) FROM user;"
