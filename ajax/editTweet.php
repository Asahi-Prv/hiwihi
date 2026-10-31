<?php

declare(strict_types=1);

require_once __DIR__ . '/../include/ajaxBootstrap.php';

ajaxRequirePost();
$viewerID = ajaxRequireLogin();
ajaxRequireCsrf();

$tweetID = getPOSTInt('id');
$text = trim(postString('text'));
$tweet = TweetTable::find($tweetID);

if ($tweet === null) {
    jsonError('ツイートが見つかりませんでした。', 404);
}
if ((int) $tweet['user_id'] !== $viewerID) {
    jsonError('自分のツイートのみ編集できます。', 403);
}

$validator = new Validator();
$validator->validateTweet($text);
if ($validator->hasErrors()) {
    jsonError($validator->firstError(), 422, ['errors' => $validator->errors()]);
}

TweetTable::update($tweetID, $viewerID, $text);
jsonResponse([
    'ok' => true,
    'message' => 'ツイートを編集しました。',
    'data' => ['id' => $tweetID, 'text' => $text],
]);
