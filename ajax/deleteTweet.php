<?php

declare(strict_types=1);

require_once __DIR__ . '/../include/ajaxBootstrap.php';

ajaxRequirePost();
$viewerID = ajaxRequireLogin();
ajaxRequireCsrf();

$tweetID = getPOSTInt('id');
$tweet = TweetTable::find($tweetID);

if ($tweet === null) {
    jsonError('ツイートが見つかりませんでした。', 404);
}
if ((int) $tweet['user_id'] !== $viewerID) {
    jsonError('自分のツイートのみ削除できます。', 403);
}

if (!TweetTable::softDelete($tweetID, $viewerID)) {
    jsonError('ツイートを削除できませんでした。', 500);
}

jsonResponse([
    'ok' => true,
    'message' => 'ツイートを削除しました。',
    'data' => ['id' => $tweetID],
]);
