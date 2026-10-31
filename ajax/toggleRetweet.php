<?php

declare(strict_types=1);

require_once __DIR__ . '/../include/ajaxBootstrap.php';

ajaxRequirePost();
$viewerID = ajaxRequireLogin();
ajaxRequireCsrf();

$tweetID = getPOSTInt('id');
if ($tweetID <= 0 || !TweetTable::exists($tweetID)) {
    jsonError('ツイートが見つかりませんでした。', 404);
}

$active = RetweetTable::toggle($viewerID, $tweetID);
jsonResponse([
    'ok' => true,
    'message' => $active ? 'リツイートしました。' : 'リツイートを解除しました。',
    'data' => [
        'id' => $tweetID,
        'active' => $active,
        'count' => RetweetTable::count($tweetID),
    ],
]);
