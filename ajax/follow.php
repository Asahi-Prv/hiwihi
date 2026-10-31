<?php

declare(strict_types=1);

require_once __DIR__ . '/../include/ajaxBootstrap.php';

ajaxRequirePost();
$viewerID = ajaxRequireLogin();
ajaxRequireCsrf();

$targetID = getPOSTInt('user_id');
if ($targetID <= 0 || UserTable::findPublic($targetID) === null) {
    jsonError('ユーザーが見つかりませんでした。', 404);
}
if ($targetID === $viewerID) {
    jsonError('自分自身はフォローできません。', 422);
}

$active = FollowTable::toggle($viewerID, $targetID);
jsonResponse([
    'ok' => true,
    'message' => $active ? 'フォローしました。' : 'フォローを解除しました。',
    'data' => [
        'user_id' => $targetID,
        'active' => $active,
        'followers' => FollowTable::countFollowers($targetID),
        'following' => FollowTable::countFollowing($targetID),
    ],
]);
