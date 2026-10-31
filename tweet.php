<?php

declare(strict_types=1);

require_once __DIR__ . '/include/redirect2login.php';
require_once __DIR__ . '/include/tweetList.php';

$viewerID = Auth::id();
$tweetID = getGETInt('id');
$tweet = $tweetID > 0 ? TweetTable::findWithUser($tweetID, $viewerID) : null;
if ($tweet === null) {
    abort404('ツイートが見つかりませんでした。');
}

if (isPost()) {
    $validator = new Validator();
    $text = trim(postString('tweet'));

    if (!Csrf::validate()) {
        $validator->add('tweet', 'セッションの有効期限が切れました。ページを再読み込みしてください。');
    } else {
        $validator->validateTweet($text);
    }

    if ($validator->hasErrors()) {
        $replyError = $validator->firstError();
    } else {
        TweetTable::create($text, $viewerID, $tweetID);
        Session::flash('success', '返信しました。');
        redirect('tweet.php?id=' . $tweetID);
    }
}

$replies = TweetTable::listReplies($tweetID, $viewerID);
$parent = null;
if ((int) ($tweet['replyto_id'] ?? 0) > 0) {
    $parent = TweetTable::findWithUser((int) $tweet['replyto_id'], $viewerID);
}

$pageTitle = 'ツイート詳細';
require_once __DIR__ . '/include/header.php';
?>

<main>
    <div class="inner tweetDetailWrap">
        <?php if ($parent !== null): ?>
            <section class="parentTweetSection">
                <h2 class="mb1rem">返信先</h2>
                <?php echo renderTweet($parent, $viewerID, 'detail'); ?>
            </section>
        <?php endif; ?>

        <section class="mainTweetSection">
            <h2 class="mb1rem">ツイート</h2>
            <?php echo renderTweet($tweet, $viewerID, 'detail'); ?>
        </section>

        <section class="replySection">
            <h2 class="mb1rem">返信する</h2>
            <?php if (isset($replyError) && $replyError !== ''): ?>
                <p class="errmsg" role="alert"><?php echo e($replyError); ?></p>
            <?php endif; ?>
            <form action="tweet?id=<?php echo $tweetID; ?>" method="post" class="replyForm">
                <?php echo Csrf::field(); ?>
                <textarea name="tweet" class="tweetInput" rows="4" maxlength="<?php echo TWEET_MAX_LENGTH; ?>"
                          placeholder="返信を入力" required></textarea>
                <button type="submit" class="btn-rr btnColor-bghiwihi">返信する</button>
            </form>
        </section>

        <section class="repliesSection">
            <h2 class="mb1rem">返信一覧（<?php echo (int) ($tweet['reply_count'] ?? 0); ?>件）</h2>
            <div class="tweetList">
                <?php echo renderTweetList($replies, $viewerID, 'reply'); ?>
            </div>
        </section>
    </div>
</main>

<script src="js/tweetActions.js"></script>
<script src="js/socialActions.js"></script>
<?php require_once __DIR__ . '/include/footer.php'; ?>
