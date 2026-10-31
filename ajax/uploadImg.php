<?php

declare(strict_types=1);

require_once __DIR__ . '/../include/ajaxBootstrap.php';

ajaxRequirePost();
$viewerID = ajaxRequireLogin();
ajaxRequireCsrf();

$file = $_FILES['img'] ?? null;
if (
    !is_array($file)
    || !isset($file['error'], $file['tmp_name'], $file['size'])
    || is_array($file['error'])
    || is_array($file['tmp_name'])
    || is_array($file['size'])
) {
    jsonError('画像が選択されていません。', 422);
}
if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    $message = match ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE)) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => '画像サイズが大きすぎます。5MB以下にしてください。',
        UPLOAD_ERR_NO_FILE => '画像が選択されていません。',
        default => '画像のアップロードに失敗しました。',
    };
    jsonError($message, 422);
}

$size = (int) ($file['size'] ?? 0);
if ($size <= 0 || $size > UPLOAD_MAX_BYTES) {
    jsonError('画像サイズは5MB以下にしてください。', 422);
}
if (!is_uploaded_file((string) $file['tmp_name'])) {
    jsonError('不正なアップロードです。', 400);
}

$imageInfo = @getimagesize((string) $file['tmp_name']);
if ($imageInfo === false) {
    jsonError('画像ファイルを確認できませんでした。', 422);
}
$mime = (string) ($imageInfo['mime'] ?? '');
if (!array_key_exists($mime, UPLOAD_ALLOWED_MIME)) {
    jsonError('JPEG / PNG / GIF / WebP のみアップロードできます。', 422);
}
$width = (int) ($imageInfo[0] ?? 0);
$height = (int) ($imageInfo[1] ?? 0);
if ($width <= 0 || $height <= 0 || $width > 8000 || $height > 8000 || ($width * $height) > 40_000_000) {
    jsonError('画像の解像度が大きすぎます。', 422);
}
$extension = UPLOAD_ALLOWED_MIME[$mime];
$filename = bin2hex(random_bytes(16)) . '.' . $extension;

if (!is_dir(UPLOAD_DIR) && !@mkdir(UPLOAD_DIR, 0775, true)) {
    jsonError('アップロード先を作成できませんでした。', 500);
}
$destination = UPLOAD_DIR . '/' . $filename;
if (!move_uploaded_file((string) $file['tmp_name'], $destination)) {
    jsonError('画像を保存できませんでした。', 500);
}
@chmod($destination, 0644);

$current = UserTable::find($viewerID);
$previousIcon = is_array($current) && is_string($current['icon'] ?? null) ? $current['icon'] : '';

UserTable::updateIcon($viewerID, $filename);
Auth::refresh();

if (
    $previousIcon !== ''
    && preg_match('/\A[a-f0-9]{32,64}\.(?:jpg|jpeg|png|gif|webp)\z/i', $previousIcon) === 1
    && is_file(UPLOAD_DIR . '/' . $previousIcon)
) {
    @unlink(UPLOAD_DIR . '/' . $previousIcon);
}

jsonResponse([
    'ok' => true,
    'message' => 'プロフィール画像を更新しました。',
    'data' => [
        'url' => UPLOAD_URL . '/' . $filename,
        'filename' => $filename,
    ],
]);
