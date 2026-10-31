<?php

declare(strict_types=1);

require_once __DIR__ . '/../include/ajaxBootstrap.php';
require_once __DIR__ . '/../include/tweetList.php';

ajaxRequirePost();
$viewerID = ajaxRequireLogin();
ajaxRequireCsrf();

$limit = max(1, min(50, getPOSTInt('limit', 10)));
$offset = max(0, getPOSTInt('offset', 0));
$userID = getPOSTInt('user_id');
$filter = postString('filter') === 'following' ? 'following' : 'all';

if ($userID > 0) {
    $tweets = TweetTable::listByUser($userID, $viewerID, $limit + 1, $offset);
    $context = 'profile';
} else {
    $tweets = TweetTable::listTimeline($viewerID, $limit + 1, $offset, $filter === 'following');
    $context = 'timeline';
}

$hasMore = count($tweets) > $limit;
$tweets = array_slice($tweets, 0, $limit);

jsonResponse([
    'ok' => true,
    'data' => [
        'html' => renderTweetList($tweets, $viewerID, $context),
        'hasMore' => $hasMore,
        'count' => count($tweets),
        'nextOffset' => $offset + count($tweets),
    ],
]);
