<?php

declare(strict_types=1);

require_once __DIR__ . '/../include/ajaxBootstrap.php';
require_once __DIR__ . '/../include/tweet_box.php';

ajaxRequirePost();
$viewerID = ajaxRequireLogin();
ajaxRequireCsrf();

$text = trim(postString('tweet'));
$replyToID = getPOSTInt('reply_to');
$validator = new Validator();
$validator->validateTweet($text);

if ($replyToID > 0 && !TweetTable::exists($replyToID)) {
    $validator->add('tweet', '返信先のツイートが見つかりません。');
}
if ($validator->hasErrors()) {
    jsonError($validator->firstError(), 422, ['errors' => $validator->errors()]);
}

$tweetID = TweetTable::create($text, $viewerID, $replyToID > 0 ? $replyToID : null);
$tweet = TweetTable::findWithUser($tweetID, $viewerID);
if ($tweet === null) {
    jsonError('ツイートの投稿に失敗しました。', 500);
}

jsonResponse([
    'ok' => true,
    'message' => 'ツイートしました。',
    'data' => [
        'id' => $tweetID,
        'html' => renderTweet($tweet, $viewerID, $replyToID > 0 ? 'reply' : 'timeline'),
    ],
]);
